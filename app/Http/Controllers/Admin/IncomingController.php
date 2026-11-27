<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transmittal;
use App\Models\InventoryItem;
use App\Models\Batch;
use App\Models\OutgoingSlip;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class IncomingController extends Controller
{
    public function index(Request $request)
    {
        $query = Transmittal::with(['items', 'encoder'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transmittal_no', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($request->filled('brand')) {
            $query->where('brand', $request->brand);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transmittals = $query->paginate(15)->withQueryString();
        $brands = Transmittal::select('brand')->whereNotNull('brand')->where('brand', '!=', '')->distinct()->pluck('brand');

        return view('admin.incoming.index', compact('transmittals', 'brands'));
    }

    public function create()
    {
        $nextTransmittalNo = '';
        $clients = User::where('role', 'client')
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->where('status', 'active')
            ->select('company_name')
            ->distinct()
            ->orderBy('company_name', 'asc')
            ->get();

        return view('admin.incoming.create', compact('nextTransmittalNo', 'clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'transmittal_no' => 'required|string|max:100|unique:transmittals,transmittal_no',
            'company_name' => 'required|string|max:255',
        ], [
            'transmittal_no.unique' => 'The transmittal number has already been encoded/taken. Please use a unique transmittal number.',
        ]);

        $transmittal = DB::transaction(function () use ($request) {
            $transmittalNo = trim($request->input('transmittal_no'));
            $customStatus = $request->filled('status') ? trim($request->input('status')) : null;

            $transmittal = Transmittal::create([
                'transmittal_no' => $transmittalNo,
                'company_name' => $request->input('company_name'),
                'date_received' => $request->input('date_received', now()->format('Y-m-d')),
                'brand' => $request->input('brand'),
                'model' => $request->input('model'),
                'status' => $customStatus,
                'notes' => $request->input('notes'),
                'encoded_by' => Auth::id(),
            ]);

            $serials = $request->input('serial_number', []);
            $macs = $request->input('mac_address', []);
            $boxes = $request->input('box_no', []);
            $models = $request->input('row_model', []);
            $brands = $request->input('row_brand', []);

            $itemCount = 0;

            if (is_array($serials)) {
                foreach ($serials as $i => $sn) {
                    $mac = $macs[$i] ?? null;
                    $box = $boxes[$i] ?? null;
                    $rowModel = !empty($models[$i]) ? trim($models[$i]) : $transmittal->model;
                    $rowBrand = !empty($brands[$i]) ? trim($brands[$i]) : $transmittal->brand;

                    if (!empty($sn) || !empty($mac) || !empty($box)) {
                        $itemCount++;
                        InventoryItem::create([
                            'transmittal_id' => $transmittal->id,
                            'item_no' => $itemCount,
                            'brand' => $rowBrand,
                            'model' => $rowModel,
                            'serial_number' => $sn ? trim($sn) : null,
                            'mac_address' => $mac ? trim($mac) : null,
                            'box_no' => $box ? trim($box) : null,
                            'technical_diagnostic' => null,
                            'replace_parts' => null,
                            'repair_status' => $customStatus ?: 'In process',
                            'stock_status' => 'IN_STOCK',
                            'company_name' => $transmittal->company_name,
                            'date_delivered' => $transmittal->date_received,
                            'encoded_by' => Auth::id(),
                        ]);
                    }
                }
            }

            $transmittal->update([
                'total_quantity' => $itemCount,
            ]);

            ActivityLog::log('INCOMING_CREATED', "Created Incoming Transmittal {$transmittal->transmittal_no} with {$itemCount} items.");

            return $transmittal;
        });

        return redirect()->route('admin.incoming.edit', $transmittal->id)->with('success', "Incoming Transmittal {$transmittal->transmittal_no} created successfully! You can now scan barcodes.");
    }

    public function show($id)
    {
        $transmittal = Transmittal::with(['items.encoder', 'encoder'])->findOrFail($id);
        return view('admin.incoming.show', compact('transmittal'));
    }

    public function edit($id)
    {
        $transmittal = Transmittal::with(['items.encoder', 'encoder'])->findOrFail($id);
        $clients = User::where('role', 'client')
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->where('status', 'active')
            ->select('company_name')
            ->distinct()
            ->orderBy('company_name', 'asc')
            ->get();
        $encoders = User::whereIn('role', ['admin', 'encoder'])
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.incoming.edit', compact('transmittal', 'clients', 'encoders'));
    }

    public function update(Request $request, $id)
    {
        $transmittal = Transmittal::findOrFail($id);

        $request->validate([
            'transmittal_no' => [
                'required',
                'string',
                'max:100',
                Rule::unique('transmittals', 'transmittal_no')->ignore($transmittal->id),
            ],
            'company_name' => 'required|string|max:255',
        ], [
            'transmittal_no.unique' => 'The transmittal number has already been taken by another record.',
        ]);

        $result = DB::transaction(function () use ($request, $transmittal) {
            $transmittal->update([
                'transmittal_no' => trim($request->input('transmittal_no', $transmittal->transmittal_no)),
                'company_name' => $request->input('company_name', $transmittal->company_name),
                'date_received' => $request->input('date_received', $transmittal->date_received),
                'brand' => $request->input('brand', $transmittal->brand),
                'model' => $request->input('model', $transmittal->model),
                'status' => $request->filled('status') ? trim($request->input('status')) : null,
                'notes' => $request->input('notes', $transmittal->notes),
            ]);

            // Support items_json (immune to PHP max_input_vars truncation) with fallback to standard arrays
            $itemIds = [];
            $serials = [];
            $macs = [];
            $boxes = [];
            $models = [];
            $brands = [];
            $itemEncoders = [];
            $allowedDuplicates = [];

            if ($request->filled('items_json')) {
                $parsed = json_decode($request->input('items_json'), true);
                if (is_array($parsed)) {
                    foreach ($parsed as $p) {
                        $itemIds[] = $p['id'] ?? null;
                        $serials[] = $p['serial_number'] ?? null;
                        $macs[] = $p['mac_address'] ?? null;
                        $boxes[] = $p['box_no'] ?? null;
                        $models[] = $p['model'] ?? null;
                        $brands[] = $p['brand'] ?? null;
                        $itemEncoders[] = !empty($p['encoded_by']) ? (int) $p['encoded_by'] : null;
                        $allowedDuplicates[] = !empty($p['is_allowed_duplicate']);
                    }
                }
            } else {
                $itemIds = $request->input('item_id', []);
                $serials = $request->input('serial_number', []);
                $macs = $request->input('mac_address', []);
                $boxes = $request->input('box_no', []);
                $models = $request->input('row_model', []);
                $brands = $request->input('row_brand', []);
                $itemEncoders = $request->input('row_encoded_by', []);
                $allowedDuplicates = [];
            }

            // Gather deleted item IDs from JSON payload or standard arrays
            $deletedIds = [];
            if ($request->filled('deleted_item_ids_json')) {
                $parsedDeleted = json_decode($request->input('deleted_item_ids_json'), true);
                if (is_array($parsedDeleted)) {
                    $deletedIds = array_map('intval', array_filter($parsedDeleted));
                }
            }
            $formDeleted = $request->input('deleted_item_ids', []);
            if (!empty($formDeleted) && is_array($formDeleted)) {
                $deletedIds = array_unique(array_merge($deletedIds, array_map('intval', array_filter($formDeleted))));
            }

            // If items_json was submitted, any existing DB item for this transmittal that is absent from the form should also be deleted
            if ($request->filled('items_json')) {
                $submittedExistingIds = array_values(array_filter(array_map('intval', $itemIds)));
                $dbItemIds = InventoryItem::where('transmittal_id', $transmittal->id)->pluck('id')->toArray();
                $missingIds = array_diff($dbItemIds, $submittedExistingIds);
                if (!empty($missingIds)) {
                    $deletedIds = array_unique(array_merge($deletedIds, $missingIds));
                }
            }

            if (!empty($deletedIds)) {
                InventoryItem::where('transmittal_id', $transmittal->id)
                    ->whereIn('id', array_values($deletedIds))
                    ->whereNull('outgoing_slip_id')
                    ->where(function ($q) {
                        $q->whereNull('stock_status')
                          ->orWhere('stock_status', '!=', 'RELEASED');
                    })
                    ->delete();
            }

            $keptIds = [];
            $savedCount = 0;
            $duplicateSerials = [];
            $seenSerialsInForm = [];

            if (is_array($serials)) {
                $maxItemNo = InventoryItem::where('transmittal_id', $transmittal->id)->max('item_no') ?? 0;
                $applyModelToAll = $request->boolean('apply_model_to_all');
                $headerModel = trim($request->input('model', $transmittal->model));

                foreach ($serials as $i => $sn) {
                    $itemId = $itemIds[$i] ?? null;
                    $mac = $macs[$i] ?? null;
                    $box = $boxes[$i] ?? null;
                    $isAllowedDup = $allowedDuplicates[$i] ?? false;
                    $rowEncoderId = !empty($itemEncoders[$i]) ? (int) $itemEncoders[$i] : null;
                    $rowModel = ($applyModelToAll && !empty($headerModel))
                        ? $headerModel
                        : (!empty($models[$i]) ? trim($models[$i]) : $transmittal->model);
                    $rowBrand = !empty($brands[$i]) ? trim($brands[$i]) : $transmittal->brand;

                    // If completely empty blank row, skip it
                    if (empty($sn) && empty($mac) && empty($box) && empty($itemId)) {
                        continue;
                    }

                    $snTrimmed = $sn ? trim($sn) : null;
                    $isDuplicate = false;

                    if (!empty($snTrimmed)) {
                        // 1. Check if duplicate within current batch in the form
                        if (in_array($snTrimmed, $seenSerialsInForm)) {
                            if (!$isAllowedDup) {
                                $duplicateSerials[] = $snTrimmed;
                                $isDuplicate = true;
                            }
                        } else {
                            // 2. Check if duplicate in the database (other items)
                            $dupCheck = InventoryItem::where('serial_number', $snTrimmed);
                            if ($itemId) {
                                $dupCheck->where('id', '!=', $itemId);
                            }
                            if ($dupCheck->exists()) {
                                if (!$isAllowedDup) {
                                    $duplicateSerials[] = $snTrimmed;
                                    $isDuplicate = true;
                                }
                            }
                        }
                    }

                    if ($isDuplicate) {
                        // If it's an existing item that user changed to duplicate, keep existing item record without updating it to the duplicate serial
                        if ($itemId) {
                            $keptIds[] = $itemId;
                        }
                        continue;
                    }

                    if (!empty($snTrimmed)) {
                        $seenSerialsInForm[] = $snTrimmed;
                    }

                    if ($itemId) {
                        $item = InventoryItem::where('transmittal_id', $transmittal->id)->find($itemId);
                        if ($item) {
                            $wasUnscanned = empty($item->serial_number) && empty($item->mac_address);
                            $hasScanNow = !empty($snTrimmed) || !empty($mac);
                            $snChanged = $snTrimmed !== $item->serial_number;

                            // If this row was previously unscanned, or serial was newly scanned/changed, credit active encoder
                            if (($wasUnscanned && $hasScanNow) || ($hasScanNow && $snChanged) || empty($item->encoded_by)) {
                                $finalEncodedBy = $rowEncoderId ?: Auth::id();
                            } else {
                                $finalEncodedBy = $item->encoded_by ?: ($rowEncoderId ?: Auth::id());
                            }

                            $updatePayload = [
                                'brand' => $rowBrand ?: $item->brand,
                                'model' => $rowModel ?: $item->model,
                                'serial_number' => $snTrimmed,
                                'mac_address' => $mac ? trim($mac) : null,
                                'box_no' => $box ? trim($box) : null,
                                'company_name' => $transmittal->company_name,
                                'encoded_by' => $finalEncodedBy,
                            ];
                            $item->update($updatePayload);
                            $keptIds[] = $item->id;
                            $savedCount++;
                        }
                    } else {
                        $finalEncodedBy = $rowEncoderId ?: Auth::id();

                        $newItem = InventoryItem::create([
                            'transmittal_id' => $transmittal->id,
                            'item_no' => ++$maxItemNo,
                            'brand' => $rowBrand ?: $transmittal->brand,
                            'model' => $rowModel ?: $transmittal->model,
                            'serial_number' => $snTrimmed,
                            'mac_address' => $mac ? trim($mac) : null,
                            'box_no' => $box ? trim($box) : null,
                            'technical_diagnostic' => null,
                            'replace_parts' => null,
                            'repair_status' => $transmittal->status ?: 'In process',
                            'stock_status' => 'IN_STOCK',
                            'company_name' => $transmittal->company_name,
                            'date_delivered' => $transmittal->date_received,
                            'encoded_by' => $finalEncodedBy,
                        ]);
                        $keptIds[] = $newItem->id;
                        $savedCount++;
                    }
                }
            }

            // Re-sequence item_no for all items in the transmittal to keep clean 1..N order
            $allItems = InventoryItem::where('transmittal_id', $transmittal->id)
                ->orderBy('item_no', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            foreach ($allItems as $seqIndex => $transmittalItem) {
                $targetNo = $seqIndex + 1;
                if ($transmittalItem->item_no !== $targetNo) {
                    $transmittalItem->update(['item_no' => $targetNo]);
                }
            }

            $transmittal->recalculateQuantities();
            ActivityLog::log('INCOMING_UPDATED', "Updated Incoming Transmittal {$transmittal->transmittal_no}. Saved: {$savedCount} items.");

            return [
                'savedCount' => $savedCount,
                'duplicateSerials' => $duplicateSerials,
            ];
        });

        if (!empty($result['duplicateSerials'])) {
            $uniqueDuplicates = array_unique($result['duplicateSerials']);
            $dupCount = count($uniqueDuplicates);
            $dupList = implode(', ', $uniqueDuplicates);

            return redirect()->route('admin.incoming.show', $transmittal->id)
                ->with('warning', "<strong>Nai-save ang {$result['savedCount']} valid item(s).</strong><br><br><span style='color: #DC2626;'>May <strong>{$dupCount}</strong> duplicate serial(s) na <u>HINDI nai-save</u> dahil existing na sa system:</span><br><code style='background: #FEF2F2; color: #DC2626; padding: 4px 8px; border-radius: 4px; display: inline-block; margin-top: 6px;'>{$dupList}</code>");
        }

        return redirect()->route('admin.incoming.show', $transmittal->id)
            ->with('success', "Transmittal {$transmittal->transmittal_no} updated successfully! ({$result['savedCount']} items saved)");
    }

    public function destroy($id)
    {
        $transmittal = Transmittal::findOrFail($id);
        $no = $transmittal->transmittal_no;

        // Collect all batch IDs and outgoing slip IDs linked to the items of this transmittal
        $batchIds = $transmittal->items()->whereNotNull('batch_id')->pluck('batch_id')->unique()->toArray();
        $outgoingSlipIds = $transmittal->items()->whereNotNull('outgoing_slip_id')->pluck('outgoing_slip_id')->unique()->toArray();

        // 1. Delete all items belonging to this transmittal
        $transmittal->items()->delete();

        // 2. Delete the transmittal itself
        $transmittal->delete();

        // 3. For any affected batches, if they have no items remaining, delete them
        if (!empty($batchIds)) {
            foreach ($batchIds as $bId) {
                $batch = Batch::find($bId);
                if ($batch && $batch->items()->count() === 0) {
                    $batch->delete();
                }
            }
        }

        // 4. For any affected outgoing slips, if they have no items remaining, delete them
        if (!empty($outgoingSlipIds)) {
            foreach ($outgoingSlipIds as $sId) {
                $slip = OutgoingSlip::find($sId);
                if ($slip && $slip->items()->count() === 0) {
                    $slip->delete();
                }
            }
        }

        // 5. Always purge any orphaned empty batches
        Batch::doesntHave('items')->delete();

        ActivityLog::log('INCOMING_DELETED', "Deleted Incoming Transmittal {$no} and all its units, batches, and reports.");

        return redirect()->route('admin.incoming.index')->with('success', "Transmittal {$no} at lahat ng mga nauugnay na items, traceability batches, at outgoing reports nito ay ganap nang nabura.");
    }

    /**
     * Print report: unified report grouped per Model ("isang buo pero naka per model lang")
     */
    public function print(Request $request, $id)
    {
        $transmittal = Transmittal::with(['items', 'encoder'])->findOrFail($id);

        $filterModel = $request->query('model');

        $query = $transmittal->items();
        if ($filterModel) {
            $query->where('model', $filterModel);
        }

        $allItems = $query->orderBy('model')->orderBy('item_no')->get();

        // Group items by model for clear breakdown
        $itemsByModel = $allItems->groupBy(function($item) {
            return trim($item->model ?: 'Unassigned Model');
        });

        return view('print.incoming_slip', compact('transmittal', 'itemsByModel', 'allItems', 'filterModel'));
    }

    /**
     * Real-time polling API: Get all items for the transmittal
     */
    public function getItems(Request $request, $id)
    {
        /** @var Transmittal $transmittal */
        $transmittal = Transmittal::with(['items.encoder'])->findOrFail($id);

        $currentUserId = $request->input('encoder_id') ? (int) $request->input('encoder_id') : Auth::id();
        $myScannedCount = 0;
        $encoderCounts = [];

        $itemsData = $transmittal->items->map(function ($item) use ($currentUserId, &$myScannedCount, &$encoderCounts) {
            $hasScan = !empty($item->serial_number) || !empty($item->mac_address);
            $encName = $item->encoder ? $item->encoder->name : 'Staff';
            if ($hasScan) {
                if ($item->encoded_by == $currentUserId) {
                    $myScannedCount++;
                }
                $encoderCounts[$encName] = ($encoderCounts[$encName] ?? 0) + 1;
            }

            return [
                'id' => $item->id,
                'item_no' => $item->item_no,
                'brand' => $item->brand ?? '',
                'model' => $item->model ?? '',
                'serial_number' => $item->serial_number ?? '',
                'mac_address' => $item->mac_address ?? '',
                'box_no' => $item->box_no ?? '',
                'stock_status' => $item->stock_status,
                'repair_status' => $item->repair_status,
                'encoded_by' => $item->encoded_by,
                'encoder_name' => $encName,
                'updated_at' => $item->updated_at ? $item->updated_at->toIso8601String() : null,
            ];
        });

        return response()->json([
            'success' => true,
            'transmittal' => [
                'id' => $transmittal->id,
                'transmittal_no' => $transmittal->transmittal_no,
                'company_name' => $transmittal->company_name,
                'brand' => $transmittal->brand,
                'model' => $transmittal->model,
                'status' => $transmittal->status,
                'total_quantity' => $transmittal->total_quantity,
            ],
            'my_scanned_count' => $myScannedCount,
            'encoder_counts' => $encoderCounts,
            'items' => $itemsData,
        ]);
    }

    /**
     * Auto-save single row item (Create or Update) + Duplicate Detection
     */
    public function saveItem(Request $request, $id)
    {
        $transmittal = Transmittal::findOrFail($id);

        $itemId = $request->input('item_id');
        $targetItemNo = $request->filled('target_item_no') ? (int) $request->input('target_item_no') : null;
        $sn = $request->filled('serial_number') ? trim($request->input('serial_number')) : null;
        $mac = $request->filled('mac_address') ? trim($request->input('mac_address')) : null;
        $box = $request->filled('box_no') ? trim($request->input('box_no')) : null;
        $rowModel = $request->filled('model') ? trim($request->input('model')) : $transmittal->model;
        $rowBrand = $request->filled('brand') ? trim($request->input('brand')) : $transmittal->brand;
        $allowDuplicate = $request->boolean('allow_duplicate');
        $customEncoderId = $request->filled('encoded_by') ? (int) $request->input('encoded_by') : Auth::id();

        // Check duplication
        $duplicateInfo = null;
        $isDuplicate = false;

        if ($sn && !$allowDuplicate) {
            $duplicateQuery = InventoryItem::where('serial_number', $sn);
            if ($itemId) {
                $duplicateQuery->where('id', '!=', $itemId);
            }
            $existing = $duplicateQuery->with(['transmittal', 'batch'])->first();
            if ($existing) {
                $isDuplicate = true;
                $duplicateInfo = [
                    'id' => $existing->id,
                    'serial_number' => $existing->serial_number,
                    'model' => $existing->model,
                    'brand' => $existing->brand,
                    'transmittal_no' => $existing->transmittal?->transmittal_no ?? 'N/A',
                    'batch_no' => $existing->batch?->batch_no ?? 'Not yet batched',
                    'repair_status' => $existing->repair_status,
                    'stock_status' => $existing->stock_status,
                    'date_delivered' => $existing->date_delivered ? $existing->date_delivered->format('Y-m-d') : null,
                    'company_name' => $existing->company_name,
                ];

                return response()->json([
                    'success' => false,
                    'is_duplicate' => true,
                    'message' => "DUPLICATE BLOCKED: Serial Number \"{$sn}\" already exists in Transmittal {$duplicateInfo['transmittal_no']}!",
                    'duplicate_info' => $duplicateInfo,
                    'transmittal' => [
                        'total_quantity' => $transmittal->total_quantity,
                    ],
                ]);
            }
        }

        $item = null;

        if ($itemId) {
            $item = InventoryItem::where('transmittal_id', $transmittal->id)->find($itemId);
            if ($item) {
                $itemPayload = [
                    'serial_number' => $sn,
                    'mac_address' => $mac,
                    'box_no' => $box,
                    'brand' => $rowBrand ?: $item->brand,
                    'model' => $rowModel ?: $item->model,
                    'company_name' => $transmittal->company_name,
                ];
                if (!empty($sn) || !empty($mac)) {
                    $itemPayload['encoded_by'] = $customEncoderId;
                }
                $item->update($itemPayload);
            }
        } elseif ($targetItemNo !== null) {
            $existingAtTarget = InventoryItem::where('transmittal_id', $transmittal->id)
                ->where('item_no', $targetItemNo)
                ->first();

            if ($existingAtTarget && (empty($existingAtTarget->serial_number) && empty($existingAtTarget->mac_address))) {
                $item = $existingAtTarget;
                $item->update([
                    'serial_number' => $sn,
                    'mac_address' => $mac,
                    'box_no' => $box,
                    'brand' => $rowBrand ?: $item->brand,
                    'model' => $rowModel ?: $item->model,
                    'company_name' => $transmittal->company_name,
                    'encoded_by' => $customEncoderId,
                ]);
            } else {
                $resolvedItemNo = $targetItemNo;
                if ($existingAtTarget) {
                    $occupied = InventoryItem::where('transmittal_id', $transmittal->id)
                        ->where(function ($q) {
                            $q->whereNotNull('serial_number')->where('serial_number', '!=', '')
                              ->orWhereNotNull('mac_address')->where('mac_address', '!=', '');
                        })
                        ->pluck('item_no')
                        ->flip()
                        ->toArray();

                    while (isset($occupied[$resolvedItemNo])) {
                        $resolvedItemNo++;
                    }

                    $emptyAtResolved = InventoryItem::where('transmittal_id', $transmittal->id)
                        ->where('item_no', $resolvedItemNo)
                        ->first();

                    if ($emptyAtResolved) {
                        $item = $emptyAtResolved;
                        $item->update([
                            'serial_number' => $sn,
                            'mac_address' => $mac,
                            'box_no' => $box,
                            'brand' => $rowBrand ?: $item->brand,
                            'model' => $rowModel ?: $item->model,
                            'company_name' => $transmittal->company_name,
                            'encoded_by' => $customEncoderId,
                        ]);
                    }
                }

                if (!$item) {
                    $item = InventoryItem::create([
                        'transmittal_id' => $transmittal->id,
                        'item_no' => $resolvedItemNo,
                        'brand' => $rowBrand ?: $transmittal->brand,
                        'model' => $rowModel ?: $transmittal->model,
                        'serial_number' => $sn,
                        'mac_address' => $mac,
                        'box_no' => $box,
                        'repair_status' => $transmittal->status ?: 'In process',
                        'stock_status' => 'IN_STOCK',
                        'company_name' => $transmittal->company_name,
                        'date_delivered' => $transmittal->date_received,
                        'encoded_by' => $customEncoderId,
                    ]);
                }
            }
        } else {
            if (!empty($sn) || !empty($mac) || !empty($box)) {
                $nextNo = ($transmittal->items()->max('item_no') ?? 0) + 1;
                $item = InventoryItem::create([
                    'transmittal_id' => $transmittal->id,
                    'item_no' => $nextNo,
                    'brand' => $rowBrand ?: $transmittal->brand,
                    'model' => $rowModel ?: $transmittal->model,
                    'serial_number' => $sn,
                    'mac_address' => $mac,
                    'box_no' => $box,
                    'repair_status' => $transmittal->status ?: 'In process',
                    'stock_status' => 'IN_STOCK',
                    'company_name' => $transmittal->company_name,
                    'date_delivered' => $transmittal->date_received,
                    'encoded_by' => $customEncoderId,
                ]);
            }
        }

        $transmittal->recalculateQuantities();

        $myScannedCount = InventoryItem::where('transmittal_id', $transmittal->id)
            ->where('encoded_by', $customEncoderId)
            ->where(function ($q) {
                $q->whereNotNull('serial_number')->where('serial_number', '!=', '')
                  ->orWhereNotNull('mac_address')->where('mac_address', '!=', '');
            })
            ->count();

        $encoderCounts = DB::table('inventory_items')
            ->join('users', 'users.id', '=', 'inventory_items.encoded_by')
            ->where('inventory_items.transmittal_id', $transmittal->id)
            ->where(function ($q) {
                $q->whereNotNull('inventory_items.serial_number')->where('inventory_items.serial_number', '!=', '')
                  ->orWhereNotNull('inventory_items.mac_address')->where('inventory_items.mac_address', '!=', '');
            })
            ->select('users.name', DB::raw('count(*) as count'))
            ->groupBy('users.name')
            ->pluck('count', 'name')
            ->toArray();

        $itemWithEncoder = $item ? InventoryItem::with('encoder')->find($item->id) : null;
        $encoderName = $itemWithEncoder && $itemWithEncoder->encoder ? $itemWithEncoder->encoder->name : (User::find($customEncoderId)?->name ?? 'Staff');

        return response()->json([
            'success' => true,
            'is_duplicate' => false,
            'duplicate_info' => null,
            'item' => $item ? [
                'id' => $item->id,
                'item_no' => $item->item_no,
                'brand' => $item->brand ?? '',
                'model' => $item->model ?? '',
                'serial_number' => $item->serial_number ?? '',
                'mac_address' => $item->mac_address ?? '',
                'box_no' => $item->box_no ?? '',
                'stock_status' => $item->stock_status,
                'repair_status' => $item->repair_status,
                'encoded_by' => $item->encoded_by,
                'encoder_name' => $encoderName,
                'updated_at' => $item->updated_at ? $item->updated_at->toIso8601String() : null,
            ] : null,
            'next_target_item_no' => $item ? ($item->item_no + 1) : (($targetItemNo ?: 1) + 1),
            'my_scanned_count' => $myScannedCount,
            'encoder_counts' => $encoderCounts,
            'transmittal' => [
                'total_quantity' => $transmittal->total_quantity,
            ],
        ]);
    }

    /**
     * Add single or bulk blank rows directly into database in real-time
     */
    public function addRows(Request $request, $id)
    {
        $transmittal = Transmittal::findOrFail($id);

        $quantity = max(1, min(1000, (int) $request->input('quantity', 1)));
        $brand = $request->filled('brand') ? trim($request->input('brand')) : $transmittal->brand;
        $model = $request->filled('model') ? trim($request->input('model')) : $transmittal->model;
        $boxNo = $request->filled('box_no') ? trim($request->input('box_no')) : null;

        $currentMaxNo = (int) ($transmittal->items()->max('item_no') ?? 0);
        $now = now();
        $authId = Auth::id();

        DB::transaction(function () use ($transmittal, $quantity, $brand, $model, $boxNo, $currentMaxNo, $now, $authId) {
            $insertData = [];
            for ($i = 1; $i <= $quantity; $i++) {
                $insertData[] = [
                    'transmittal_id' => $transmittal->id,
                    'item_no' => $currentMaxNo + $i,
                    'brand' => $brand,
                    'model' => $model,
                    'serial_number' => null,
                    'mac_address' => null,
                    'box_no' => $boxNo,
                    'repair_status' => $transmittal->status ?: 'In process',
                    'stock_status' => 'IN_STOCK',
                    'company_name' => $transmittal->company_name,
                    'date_delivered' => $transmittal->date_received,
                    'encoded_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            InventoryItem::insert($insertData);
            $transmittal->recalculateQuantities();
        });

        // Retrieve the newly created items with their IDs
        $newItems = InventoryItem::where('transmittal_id', $transmittal->id)
            ->where('item_no', '>', $currentMaxNo)
            ->orderBy('item_no', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'items' => $newItems->map(function ($it) {
                return [
                    'id' => $it->id,
                    'item_no' => $it->item_no,
                    'brand' => $it->brand ?? '',
                    'model' => $it->model ?? '',
                    'serial_number' => $it->serial_number ?? '',
                    'mac_address' => $it->mac_address ?? '',
                    'box_no' => $it->box_no ?? '',
                    'stock_status' => $it->stock_status,
                    'repair_status' => $it->repair_status,
                    'updated_at' => $it->updated_at ? $it->updated_at->toIso8601String() : null,
                ];
            }),
            'transmittal' => [
                'total_quantity' => $transmittal->total_quantity,
            ],
        ]);
    }

    /**
     * Delete single row item in real-time
     */
    public function deleteItem($id, $itemId)
    {
        $transmittal = Transmittal::findOrFail($id);
        $item = InventoryItem::where('transmittal_id', $transmittal->id)->find($itemId);

        if ($item) {
            $batchId = $item->batch_id;
            $item->delete();
            if ($batchId) {
                $batch = Batch::find($batchId);
                if ($batch && $batch->items()->count() === 0) {
                    $batch->delete();
                }
            }
        }

        $transmittal->recalculateQuantities();

        return response()->json([
            'success' => true,
            'transmittal' => [
                'total_quantity' => $transmittal->total_quantity,
            ],
        ]);
    }

    /**
     * Auto-save transmittal header details
     */
    public function saveHeader(Request $request, $id)
    {
        $transmittal = Transmittal::findOrFail($id);

        $transmittal->update([
            'transmittal_no' => $request->input('transmittal_no', $transmittal->transmittal_no),
            'company_name' => $request->input('company_name', $transmittal->company_name),
            'date_received' => $request->input('date_received', $transmittal->date_received),
            'brand' => $request->input('brand', $transmittal->brand),
            'model' => $request->input('model', $transmittal->model),
            'status' => $request->filled('status') ? trim($request->input('status')) : null,
            'notes' => $request->input('notes', $transmittal->notes),
        ]);

        // Sync brand/model/company to inventory items without specific overrides
        InventoryItem::where('transmittal_id', $transmittal->id)->update([
            'company_name' => $transmittal->company_name,
            'date_delivered' => $transmittal->date_received,
        ]);

        return response()->json([
            'success' => true,
            'transmittal' => $transmittal,
        ]);
    }

    /**
     * Check duplicate serial number (standalone check)
     */
    public function checkDuplicate(Request $request)
    {
        $sn = trim($request->input('serial_number') ?? '');
        $excludeId = $request->input('exclude_id');

        if (empty($sn)) {
            return response()->json(['exists' => false]);
        }

        $query = InventoryItem::with(['transmittal', 'batch', 'encoder'])
            ->where('serial_number', $sn);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            return response()->json(['exists' => false]);
        }

        $first = $items->first();

        return response()->json([
            'exists' => true,
            'count' => $items->count(),
            'item' => [
                'id' => $first->id,
                'serial_number' => $first->serial_number,
                'mac_address' => $first->mac_address,
                'brand' => $first->brand,
                'model' => $first->model,
                'box_no' => $first->box_no,
                'repair_status' => $first->repair_status,
                'stock_status' => $first->stock_status,
                'technical_diagnostic' => $first->technical_diagnostic,
                'replace_parts' => $first->replace_parts,
                'company_name' => $first->company_name,
                'transmittal_no' => $first->transmittal?->transmittal_no ?? 'N/A',
                'batch_no' => $first->batch?->batch_no ?? 'Unbatched',
                'date_delivered' => $first->date_delivered ? $first->date_delivered->format('Y-m-d') : null,
                'encoded_by' => $first->encoder?->name ?? 'System',
                'created_at' => $first->created_at ? $first->created_at->format('Y-m-d H:i') : null,
            ],
            'all_occurrences' => $items->map(function ($it) {
                return [
                    'id' => $it->id,
                    'transmittal_no' => $it->transmittal?->transmittal_no ?? 'N/A',
                    'batch_no' => $it->batch?->batch_no ?? 'Unbatched',
                    'repair_status' => $it->repair_status,
                    'stock_status' => $it->stock_status,
                    'date' => $it->date_delivered ? $it->date_delivered->format('Y-m-d') : null,
                ];
            }),
        ]);
    }

    /**
     * Detailed Serial History Lookup
     */
    public function searchSerial(Request $request)
    {
        $query = trim($request->input('query') ?? $request->input('serial') ?? '');
        if (empty($query)) {
            return response()->json(['found' => false, 'message' => 'Please enter a serial number.'], 400);
        }

        $items = InventoryItem::with(['transmittal', 'batch', 'encoder'])
            ->where('serial_number', 'like', "%{$query}%")
            ->orWhere('mac_address', 'like', "%{$query}%")
            ->latest()
            ->take(10)
            ->get();

        if ($items->isEmpty()) {
            return response()->json(['found' => false, 'message' => "No records found matching '{$query}'."]);
        }

        return response()->json([
            'found' => true,
            'count' => $items->count(),
            'items' => $items->map(function ($it) {
                return [
                    'id' => $it->id,
                    'serial_number' => $it->serial_number,
                    'mac_address' => $it->mac_address,
                    'brand' => $it->brand,
                    'model' => $it->model,
                    'box_no' => $it->box_no,
                    'repair_status' => $it->repair_status,
                    'stock_status' => $it->stock_status,
                    'technical_diagnostic' => $it->technical_diagnostic,
                    'replace_parts' => $it->replace_parts,
                    'transmittal_no' => $it->transmittal?->transmittal_no ?? 'N/A',
                    'batch_no' => $it->batch?->batch_no ?? 'Unbatched',
                    'date' => $it->date_delivered ? $it->date_delivered->format('Y-m-d') : null,
                    'company' => $it->company_name,
                    'notes' => $it->notes,
                ];
            }),
        ]);
    }

    /**
     * Batch update model directly in database via AJAX
     */
    public function updateModelAll(Request $request, $id)
    {
        $transmittal = Transmittal::findOrFail($id);
        $model = trim($request->input('model', ''));

        if ($model === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pakilagay ang Model bago mag-update.',
            ], 422);
        }

        // 1. Update transmittal header model
        $transmittal->update([
            'model' => $model,
        ]);

        // 2. Update ALL inventory items belonging to this transmittal in the database
        $affectedRows = InventoryItem::where('transmittal_id', $transmittal->id)
            ->update([
                'model' => $model,
            ]);

        ActivityLog::log(
            'INCOMING_MODEL_UPDATED',
            "Admin updated model to '{$model}' for transmittal {$transmittal->transmittal_no} ({$affectedRows} items updated)."
        );

        return response()->json([
            'success' => true,
            'message' => "Saved to database! Na-update ang model ng {$affectedRows} item(s) sa \"{$model}\".",
            'model' => $model,
            'affected_count' => $affectedRows,
        ]);
    }

    /**
     * Auto-arrange / Renumber 1..N all scanned items and remove blank gaps
     */
    public function resequence($id)
    {
        $transmittal = Transmittal::findOrFail($id);

        $count = DB::transaction(function () use ($transmittal) {
            // Remove completely empty rows if any
            InventoryItem::where('transmittal_id', $transmittal->id)
                ->where(function ($q) {
                    $q->whereNull('serial_number')->orWhere('serial_number', '');
                })
                ->where(function ($q) {
                    $q->whereNull('mac_address')->orWhere('mac_address', '');
                })
                ->delete();

            // Order items by current item_no, then id
            $items = InventoryItem::where('transmittal_id', $transmittal->id)
                ->orderBy('item_no', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($items as $index => $item) {
                $targetNo = $index + 1;
                if ($item->item_no !== $targetNo) {
                    $item->update(['item_no' => $targetNo]);
                }
            }

            $transmittal->recalculateQuantities();
            return $items->count();
        });

        ActivityLog::log(
            'INCOMING_RESEQUENCED',
            "Resequenced item numbers to clean 1..{$count} for transmittal {$transmittal->transmittal_no}."
        );

        return response()->json([
            'success' => true,
            'message' => "Matagumpay na naisaayos ang numbering! Lahat ng {$count} units ay sunod-sunod na mula 1 hanggang {$count}.",
            'total_quantity' => $count,
        ]);
    }
}
