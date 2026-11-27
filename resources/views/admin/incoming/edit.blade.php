@extends('layouts.app')

@section('title', 'Edit Incoming Repair Slip - ' . $transmittal->transmittal_no)
@section('page_title', 'Incoming Barcode Scanner & Repair Slip')

@section('content')
    <style>
        @keyframes spin {
            100% {
                transform: rotate(360deg);
            }
        }

        .spin-icon {
            display: inline-block;
            animation: spin 1s linear infinite;
        }

        @keyframes shakeRow {

            0%,
            100% {
                transform: translateX(0);
            }

            20%,
            60% {
                transform: translateX(-4px);
            }

            40%,
            80% {
                transform: translateX(4px);
            }
        }

        .row-duplicate {
            background-color: #FEF2F2 !important;
            border-left: 4px solid #EF4444 !important;
            animation: shakeRow 0.35s ease-in-out;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }

        .row-duplicate .row-sn {
            border-color: #EF4444 !important;
            background-color: #FFF5F5 !important;
            color: #DC2626 !important;
            font-weight: 700;
        }

        .is-confirmed-duplicate {
            border-left: 4px solid #2563EB !important;
            background-color: #F8FAFC !important;
        }

        .is-confirmed-duplicate .row-sn {
            border-color: #2563EB !important;
            background-color: #EFF6FF !important;
            color: #1D4ED8 !important;
            font-weight: 700;
        }

        .btn-inspect-dup {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
            padding: 2px 8px;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-inspect-dup:hover {
            background: #FCA5A5;
            color: #991B1B;
        }

        /* Modal styling */
        .lookup-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(3px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .lookup-modal.active {
            display: flex;
        }

        .lookup-modal-content {
            background: #FFFFFF;
            width: 90%;
            max-width: 650px;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: modalPop 0.2s ease-out;
        }

        @keyframes modalPop {
            from {
                transform: scale(0.95);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Dedicated Realtime Fast-Scanner Dock Styles */
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(0.8); }
        }

        .btn-range-preset {
            background: #1E293B;
            color: #94A3B8;
            border: 1px solid #334155;
            transition: all 0.15s ease;
        }

        .btn-range-preset:hover {
            background: #334155;
            color: #F8FAFC;
            border-color: #64748B;
        }

        .btn-range-preset.active {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border-color: #60A5FA !important;
            box-shadow: 0 0 10px rgba(37, 99, 235, 0.6);
        }

        .flash-save-success {
            animation: flashSuccess 0.7s ease-out;
        }

        @keyframes flashSuccess {
            0% { background-color: rgba(16, 185, 129, 0.35) !important; }
            100% { background-color: transparent !important; }
        }
    </style>

    <form action="{{ route('admin.incoming.update', $transmittal->id) }}" method="POST" id="editIncomingForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="items_json" id="itemsJsonInput" value="">
        <input type="hidden" name="deleted_item_ids_json" id="deletedItemIdsJsonInput" value="[]">

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title" style="display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-upc-scan"></i> Repair Slip: <span class="mono"
                            style="color: var(--dftm-accent);">{{ $transmittal->transmittal_no }}</span>
                    </div>
                    <div class="card-subtitle">
                        Continuous Barcode Scanning • Batch Encoding • Click 'Save Changes' to update
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 7px; background: #F8FAFC; padding: 4px 10px; border-radius: 8px; border: 1.5px solid #CBD5E1;">
                        <i class="bi bi-person-badge-fill" style="color: var(--dftm-accent); font-size: 1rem;"></i>
                        <span style="font-size: 0.76rem; font-weight: 800; color: var(--dftm-navy); text-transform: uppercase;">Scanning As:</span>
                        <select id="activeEncoderSelect" class="form-select form-select-sm" style="font-weight: 700; width: auto; min-width: 140px; padding: 3px 24px 3px 8px; font-size: 0.82rem; height: 30px;">
                            @if(isset($encoders) && $encoders->count() > 0)
                                @foreach($encoders as $enc)
                                    <option value="{{ $enc->id }}" data-name="{{ $enc->name }}" {{ (auth()->id() == $enc->id) ? 'selected' : '' }}>
                                        {{ $enc->name }} ({{ strtoupper($enc->role) }})
                                    </option>
                                @endforeach
                            @else
                                <option value="{{ auth()->id() }}" data-name="{{ auth()->user()->name }}" selected>
                                    {{ auth()->user()->name }}
                                </option>
                            @endif
                        </select>
                    </div>
                    <span class="badge badge-stock" id="liveUnitsBadge" style="font-size: 0.92rem; padding: 7px 16px;">
                        <i class="bi bi-cpu"></i> <span id="totalUnitsCount">{{ $transmittal->total_quantity }}</span> Units
                        Scanned
                    </span>
                    <div style="display: inline-flex; align-items: center; gap: 6px; background: #F8FAFC; padding: 5px 12px; border-radius: 6px; border: 1.5px solid #CBD5E1; font-size: 0.82rem; font-weight: 700;">
                        <input type="checkbox" id="chkScanModeSerialOnly" checked style="cursor: pointer; width: 16px; height: 16px; accent-color: var(--dftm-accent);">
                        <label for="chkScanModeSerialOnly" style="margin: 0; cursor: pointer; color: var(--dftm-navy); user-select: none;" title="Kapag naka-check, kusa itong lilipat sa susunod na row pagka-scan ng Serial Number nang hindi humihinto sa MAC address">
                            <i class="bi bi-lightning-charge-fill" style="color: #F59E0B;"></i> Fast Scan: Serial Only (Auto-next row)
                        </label>
                    </div>
                    <button type="button" id="btnAudioToggle" class="btn btn-outline btn-sm" style="font-weight: 700; border-color: #CBD5E1;">
                        <i class="bi bi-volume-up-fill" id="audioIcon"></i> Sound: ON
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnHeaderSave" style="font-weight: 700; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <i class="bi bi-save-fill"></i> Save Changes
                    </button>
                    <a href="{{ route('admin.incoming.print', $transmittal->id) }}" target="_blank"
                        class="btn btn-outline btn-sm">
                        <i class="bi bi-printer"></i> Print Report
                    </a>
                    <a href="{{ route('admin.incoming.print', $transmittal->id) }}?export=excel" target="_blank"
                        class="btn btn-outline btn-sm" style="color: #107C41; border-color: #107C41; font-weight: 600;">
                        <i class="bi bi-file-earmark-excel"></i> Export Excel
                    </a>
                    <a href="{{ route('admin.incoming.show', $transmittal->id) }}" class="btn btn-outline btn-sm">
                        <i class="bi bi-eye"></i> View Transmittal
                    </a>
                    <a href="{{ route('admin.incoming.index') }}" class="btn btn-outline btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>

            <div class="card-body">
                <!-- Header Row: Transmittal No, Company Name, Date Received, Brand, Model -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" style="font-weight: 700;">Transmittal Number</label>
                        <input type="text" name="transmittal_no" class="form-control mono transmittal-header-input"
                            value="{{ old('transmittal_no', $transmittal->transmittal_no) }}"
                            placeholder="e.g. TR-20260915-001" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="font-weight: 700;">Company / Client Name</label>
                        <select name="company_name" class="form-select transmittal-header-input" style="font-weight: 700;">
                            @if ($transmittal->company_name && !$clients->contains('company_name', $transmittal->company_name))
                                <option value="{{ $transmittal->company_name }}" selected>{{ $transmittal->company_name }}
                                    (Current)</option>
                            @endif
                            @foreach ($clients as $c)
                                <option value="{{ $c->company_name }}"
                                    {{ $transmittal->company_name == $c->company_name ? 'selected' : '' }}>
                                    {{ $c->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Received</label>
                        <input type="date" name="date_received" class="form-control transmittal-header-input"
                            value="{{ old('date_received', $transmittal->date_received ? $transmittal->date_received->format('Y-m-d') : '') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand</label>
                        <input type="text" name="brand" id="headerBrandInput" list="brandSuggestions"
                            class="form-control transmittal-header-input" value="{{ old('brand', $transmittal->brand) }}"
                            placeholder="e.g. HUAWEI">
                        <datalist id="brandSuggestions">
                            <option value="HUAWEI">
                            <option value="ZTE">
                            <option value="SKYWORTH">
                            <option value="FIBERHOME">
                            <option value="NOKIA">
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model</label>
                        <input type="text" name="model" id="headerModelInput"
                            class="form-control transmittal-header-input" value="{{ old('model', $transmittal->model) }}"
                            placeholder="e.g. EG8145V5">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status (Optional)</label>
                        <input type="text" name="status" list="statusSuggestions"
                            class="form-control transmittal-header-input" value="{{ old('status', $transmittal->status) }}"
                            placeholder="e.g. In process / Received">
                        <datalist id="statusSuggestions">
                            <option value="In process">
                            <option value="Received">
                            <option value="Pending Diagnostic">
                            <option value="Repaired">
                            <option value="BER">
                        </datalist>
                    </div>
                </div>

                <!-- Model Folders / Categories Bar (Nakaturo sa Model para sa Barcode Scanning) -->
                <div class="model-folders-card" style="background: #FFFFFF; border: 1.5px solid #CBD5E1; border-radius: 10px; padding: 14px 18px; margin: 16px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; border-bottom: 1px solid #E2E8F0; padding-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div style="font-weight: 800; font-size: 0.92rem; color: var(--dftm-navy); display: flex; align-items: center; gap: 7px;">
                                <i class="bi bi-folder2-open" style="color: #F59E0B; font-size: 1.25rem;"></i>
                                <span>MGA MODEL FOLDER:</span>
                            </div>
                            <div id="activeModelBadge" style="display: inline-flex; align-items: center; gap: 6px; background: #FEF3C7; border: 1px solid #FCD34D; border-radius: 20px; padding: 3px 12px; font-size: 0.78rem; font-weight: 700; color: #92400E;">
                                <i class="bi bi-geo-alt-fill" style="color: #D97706;"></i>
                                <span>Aktibong Folder: <strong id="activeModelLabel">{{ $transmittal->model ?: 'Walang Model' }}</strong></span>
                            </div>
                        </div>

                        <div>
                            <button type="button" id="btnAddModelFolder" class="btn btn-primary btn-sm" style="font-weight: 700; display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,32,91,0.25);">
                                <i class="bi bi-folder-plus" style="font-size: 1rem;"></i>
                                <span>+ Add Folder</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dynamic Folder Tabs Nav -->
                    <div id="modelFoldersNav" style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <!-- Generated via JS for existing models only -->
                    </div>

                    <div style="margin-top: 10px; font-size: 0.75rem; color: #64748B; display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-info-circle-fill" style="color: #0284C7;"></i>
                        <span>I-click ang model folder para makita o maibaril ang mga units para sa model na iyon. Pindutin ang <strong>+ Add Folder</strong> para magdagdag ng panibagong Model Folder.</span>
                    </div>
                </div>

                <!-- DEDICATED REALTIME FAST-SCANNER DOCK (Option A + B) -->
                <div class="card scanner-dock-box" style="background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%); color: #FFFFFF; border: 2px solid #3B82F6; border-radius: 12px; padding: 18px 20px; margin: 18px 0; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.4), 0 0 15px rgba(59, 130, 246, 0.2);">
                    <!-- Top Row: Starting No / Range Preset, Personal Count, Total Count, Realtime Badge -->
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 14px; margin-bottom: 14px;">
                        <!-- Left: Starting Range / Station Selector -->
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 6px; font-weight: 800; font-size: 0.88rem; color: #93C5FD;">
                                <i class="bi bi-geo-alt-fill" style="color: #60A5FA;"></i>
                                <span>STARTING NO. / STATION:</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <input type="number" id="dockTargetItemNo" class="form-control" value="1" min="1" max="9999"
                                    style="width: 85px; font-weight: 900; text-align: center; font-size: 1.05rem; background: #020617; color: #38BDF8; border: 1.5px solid #38BDF8; border-radius: 6px;"
                                    title="Dito magsisimula o magpapatuloy ang susunod mong scan">
                                <span style="font-size: 0.75rem; color: #94A3B8;">Presets:</span>
                                <div class="btn-group btn-group-sm" style="display: inline-flex; gap: 4px;">
                                    <button type="button" class="btn btn-range-preset btn-sm active" data-range="1" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 1 (Units 1-100)">#1+</button>
                                    <button type="button" class="btn btn-range-preset btn-sm" data-range="101" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 2 (Units 101-200)">#101+</button>
                                    <button type="button" class="btn btn-range-preset btn-sm" data-range="201" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 3 (Units 201-300)">#201+</button>
                                    <button type="button" class="btn btn-range-preset btn-sm" data-range="301" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 4 (Units 301-400)">#301+</button>
                                    <button type="button" class="btn btn-range-preset btn-sm" data-range="401" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 5 (Units 401-500)">#401+</button>
                                    <button type="button" class="btn btn-range-preset btn-sm" data-range="501" style="font-weight: 800; padding: 3px 9px; font-size: 0.75rem;" title="Encoder 6 (Units 501-600)">#501+</button>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Personal Count, Total Count, Realtime Sync status -->
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <!-- Personal count badge -->
                            <div id="dockPersonalCountBadge" style="display: inline-flex; align-items: center; gap: 7px; background: rgba(16, 185, 129, 0.15); border: 1.5px solid #10B981; border-radius: 20px; padding: 4px 14px; font-size: 0.82rem; font-weight: 800; color: #34D399;"
                                title="Kabuuang units na ikaw mismo ang nag-scan sa transmittal na ito">
                                <i class="bi bi-person-check-fill" style="color: #10B981; font-size: 1rem;"></i>
                                <span>IKAW: <strong id="dockPersonalCountText" style="font-size: 0.95rem; color: #FFFFFF;">0</strong> units</span>
                                <span id="dockSessionCountText" style="font-size: 0.75rem; color: #A7F3D0; opacity: 0.85;">(0 session)</span>
                            </div>

                            <!-- Total Units count badge -->
                            <div style="display: inline-flex; align-items: center; gap: 7px; background: rgba(59, 130, 246, 0.15); border: 1.5px solid #3B82F6; border-radius: 20px; padding: 4px 14px; font-size: 0.82rem; font-weight: 800; color: #93C5FD;"
                                title="Kabuuang na-scan ng lahat ng encoders">
                                <i class="bi bi-cpu-fill" style="color: #60A5FA;"></i>
                                <span>KABUUAN: <strong id="dockTotalCountText" style="font-size: 0.95rem; color: #FFFFFF;">{{ $transmittal->total_quantity }}</strong> units</span>
                            </div>

                            <!-- Realtime Status indicator -->
                            <div id="dockSyncStatusBadge" style="display: inline-flex; align-items: center; gap: 6px; background: rgba(2, 6, 23, 0.6); border: 1px solid rgba(255,255,255,0.2); border-radius: 20px; padding: 4px 12px; font-size: 0.75rem; font-weight: 700; color: #38BDF8;">
                                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #10B981; box-shadow: 0 0 8px #10B981; animation: pulseDot 1.5s infinite;"></span>
                                <span id="dockSyncStatusText">REALTIME: LIVE</span>
                            </div>

                            <!-- Auto-Arrange 1..N Button -->
                            <button type="button" id="btnResequenceUnits" class="btn btn-sm"
                                style="background: rgba(255,255,255,0.08); color: #F1F5F9; border: 1.5px solid rgba(255,255,255,0.25); font-weight: 800; font-size: 0.75rem; border-radius: 20px; padding: 4px 12px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;"
                                title="Ayusin ang numbering upang maging 1..N nang tuloy-tuloy at tanggalin ang mga bakanteng puwang bago mag-print">
                                <i class="bi bi-sort-numeric-down" style="color: #38BDF8;"></i> Auto-Arrange 1..N
                            </button>
                        </div>
                    </div>

                    <!-- Main Scanner Gun Barcode Shooting Input -->
                    <div style="display: grid; grid-template-columns: 2fr 1.5fr auto; gap: 12px; align-items: flex-end;">
                        <div>
                            <label style="display: flex; align-items: center; justify-content: space-between; font-weight: 800; font-size: 0.82rem; color: #F1F5F9; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                                <span><i class="bi bi-upc-scan" style="color: #F59E0B; margin-right: 4px;"></i> Itapat ang Barcode Gun Dito (Serial Number) *</span>
                                <span id="dockScanFlashIndicator" style="display: none; color: #10B981; font-weight: 800; font-size: 0.78rem;"><i class="bi bi-check-circle-fill"></i> SAVED!</span>
                            </label>
                            <div style="position: relative;">
                                <input type="text" id="dockSerialInput" class="form-control mono"
                                    placeholder="Barilin ang Serial Number dito..."
                                    autocomplete="off"
                                    style="font-size: 1.15rem; font-weight: 800; height: 46px; background: #020617; color: #F8FAFC; border: 2px solid #38BDF8; border-radius: 8px; padding: 6px 40px 6px 14px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);">
                                <button type="button" id="btnDockClearSerial" title="Clear input"
                                    style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #64748B; font-size: 1.1rem; cursor: pointer; display: none;">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </div>
                        </div>

                        <div id="dockMacWrapper">
                            <label style="display: block; font-weight: 800; font-size: 0.82rem; color: #CBD5E1; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                                <i class="bi bi-hdd-network" style="color: #38BDF8; margin-right: 4px;"></i> MAC Address (Opsyonal)
                            </label>
                            <input type="text" id="dockMacInput" class="form-control mono"
                                placeholder="I-scan ang MAC o iwanang blanko..."
                                autocomplete="off"
                                style="font-size: 1rem; font-weight: 700; height: 46px; background: #020617; color: #F8FAFC; border: 1.5px solid #475569; border-radius: 8px; padding: 6px 14px;">
                        </div>

                        <div>
                            <button type="button" id="btnDockInstantSave" class="btn btn-primary"
                                style="height: 46px; padding: 0 22px; font-weight: 800; font-size: 0.92rem; background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); border: 1.5px solid #60A5FA; border-radius: 8px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(37,99,235,0.4);">
                                <i class="bi bi-arrow-down-circle-fill" style="font-size: 1.1rem;"></i>
                                <span>Enter / Save</span>
                            </button>
                        </div>
                    </div>

                    <!-- Bottom Controls: Active Model/Brand Display & Fast Mode Toggles -->
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 14px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.08); font-size: 0.78rem;">
                        <div style="display: flex; align-items: center; gap: 8px; color: #CBD5E1;">
                            <i class="bi bi-folder-check" style="color: #F59E0B; font-size: 1rem;"></i>
                            <span>Aktibong Model: <strong id="dockActiveModelDisplay" style="color: #FDE68A;">{{ $transmittal->model ?: 'Walang Model' }}</strong></span>
                            <span style="opacity: 0.4;">|</span>
                            <span>Brand: <strong id="dockActiveBrandDisplay" style="color: #E2E8F0;">{{ $transmittal->brand ?: 'N/A' }}</strong></span>
                        </div>

                        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: #F1F5F9; font-weight: 700; user-select: none; margin: 0;">
                                <input type="checkbox" id="chkDockSerialOnly" checked style="width: 16px; height: 16px; cursor: pointer; accent-color: #F59E0B;">
                                <span><i class="bi bi-lightning-charge-fill" style="color: #F59E0B;"></i> Fast Baril: Serial Only (Auto-save agad)</span>
                            </label>

                            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: #F1F5F9; font-weight: 700; user-select: none; margin: 0;" title="Kapag naka-on, laging nakatutok ang cursor sa barcode box upang tuloy-tuloy ang baril">
                                <input type="checkbox" id="chkDockKeepFocus" checked style="width: 16px; height: 16px; cursor: pointer; accent-color: #10B981;">
                                <span><i class="bi bi-crosshair" style="color: #34D399;"></i> Keep Scanner Focused</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Fast Serial Search Bar & Custom Add Row Bar -->
                <div
                    style="background: #F8FAFC; border: 1px solid var(--dftm-border); border-radius: 8px; padding: 12px 16px; margin: 16px 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
                    <!-- Custom Row Generator: input e.g. 100 rows -->
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-weight: 700; font-size: 0.85rem; color: var(--dftm-navy);">
                            <i class="bi bi-grid-plus"></i> Generate Blank Scan Rows:
                        </span>
                        <input type="number" id="customRowQtyInput" class="form-control"
                            style="width: 85px; text-align: center; font-weight: 700;" value="100" min="1"
                            max="1000">
                        <button type="button" class="btn btn-accent btn-sm" id="btnGenerateCustomRows"
                            style="font-weight: 700;">
                            <i class="bi bi-plus-circle-fill"></i> Add Rows
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" id="btnLiveAddSingleRow"
                            title="Add 1 row">
                            +1 Row
                        </button>
                    </div>

                    <!-- Quick Serial Lookup tool -->
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="position: relative;">
                            <input type="text" id="quickSerialSearchInput" class="form-control mono"
                                style="width: 260px; font-size: 0.85rem;"
                                placeholder="Search serial / check duplicate...">
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" id="btnSearchSerialModal">
                            <i class="bi bi-search"></i> Search Status
                        </button>
                    </div>
                </div>

                <!-- Barcode Scanning Table -->
                <div class="subtable-container" style="margin-top: 10px;">
                    <div class="subtable-header">
                        <div>
                            <div class="subtable-title" style="display: flex; align-items: center; gap: 8px;">
                                <i class="bi bi-barcode"></i> Continuous Barcode Scanner (Deri-deritso ang Scan)
                            </div>
                            <div style="font-size: 0.78rem; color: var(--dftm-slate);">
                                Itapat ang barcode gun sa <strong>Serial Number</strong>. Kusa itong lilipat sa
                                <strong>MAC</strong> o sa <strong>susunod na row</strong> nang tuloy-tuloy. I-click ang
                                <strong>Save Changes</strong> kapag tapos na.
                            </div>
                        </div>
                    </div>

                    <!-- Column Headers -->
                    <div
                        style="display: grid; grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px; padding: 10px 12px; font-size: 0.74rem; font-weight: 800; color: var(--dftm-navy); text-transform: uppercase; background: #F1F5F9; border-radius: 6px 6px 0 0; align-items: center;">
                        <div style="text-align: center;">NO.</div>
                        <div>Serial Number (Scan Barcode)</div>
                        <div>MAC Address</div>
                        <div>Model</div>
                        <div>Brand</div>
                        <div style="text-align: center;">Encoder</div>
                        <div style="text-align: center;"></div>
                        <div style="text-align: center;">Action</div>
                    </div>

                    <div id="subtableRows">
                        @forelse($transmittal->items as $item)
                            <div class="subtable-row" data-item-id="{{ $item->id }}"
                                style="grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px;">
                                <input type="hidden" name="item_id[]" class="row-item-id" value="{{ $item->id }}">
                                <input type="hidden" name="row_encoded_by[]" class="row-encoded-by" value="{{ $item->encoded_by ?? auth()->id() }}">
                                <div class="subtable-row-num">{{ $loop->iteration }}</div>
                                <div>
                                    <input type="text" name="serial_number[]" class="form-control mono row-sn"
                                        value="{{ $item->serial_number }}" placeholder="Scan Serial Number">
                                </div>
                                <div>
                                    <input type="text" name="mac_address[]" class="form-control mono row-mac"
                                        value="{{ $item->mac_address }}" placeholder="Scan MAC Address">
                                </div>
                                <div>
                                    <input type="text" name="row_model[]" class="form-control row-model"
                                        value="{{ $item->model ?: $transmittal->model }}" placeholder="Model">
                                </div>
                                <div>
                                    <input type="text" name="row_brand[]" list="brandSuggestions" class="form-control row-brand"
                                        value="{{ $item->brand ?: $transmittal->brand }}" placeholder="Brand">
                                </div>
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <span class="badge" style="background: #F1F5F9; color: #334155; font-size: 0.72rem; font-weight: 700; border: 1px solid #E2E8F0; width: 100%; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; display: block; text-align: center;" title="Encoded by {{ $item->encoder ? $item->encoder->name : (auth()->user()->name ?? 'Staff') }}">
                                        <i class="bi bi-person"></i> <span class="row-encoder-name">{{ $item->encoder ? $item->encoder->name : (auth()->user()->name ?? 'Staff') }}</span>
                                    </span>
                                </div>
                                <div class="row-status-indicator"
                                    style="display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                    @if ($item->serial_number)
                                        <i class="bi bi-check-lg" style="color: #10B981; font-weight: 800;"></i>
                                    @endif
                                </div>
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <button type="button" class="btn btn-outline btn-icon btn-remove-row"
                                        title="Delete Row" style="color: #DC2626; border-color: #FECACA;">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="subtable-row"
                                style="grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px;">
                                <input type="hidden" name="item_id[]" class="row-item-id" value="">
                                <input type="hidden" name="row_encoded_by[]" class="row-encoded-by" value="{{ auth()->id() }}">
                                <div class="subtable-row-num">1</div>
                                <div><input type="text" name="serial_number[]" class="form-control mono row-sn"
                                        placeholder="Scan Serial Number"></div>
                                <div><input type="text" name="mac_address[]" class="form-control mono row-mac"
                                        placeholder="Scan MAC Address"></div>
                                <div><input type="text" name="row_model[]" class="form-control row-model"
                                        value="{{ $transmittal->model }}" placeholder="Model">
                                </div>
                                <div><input type="text" name="row_brand[]" list="brandSuggestions" class="form-control row-brand"
                                        value="{{ $transmittal->brand }}" placeholder="Brand">
                                </div>
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <span class="badge" style="background: #F1F5F9; color: #334155; font-size: 0.72rem; font-weight: 700; border: 1px solid #E2E8F0; width: 100%; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; display: block; text-align: center;" title="Encoded by {{ auth()->user()->name ?? 'Staff' }}">
                                        <i class="bi bi-person"></i> <span class="row-encoder-name">{{ auth()->user()->name ?? 'Staff' }}</span>
                                    </span>
                                </div>
                                <div class="row-status-indicator"
                                    style="display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                </div>
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <button type="button" class="btn btn-outline btn-icon btn-remove-row"
                                        style="color: #DC2626;">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Bottom Add Row Toolbar (No need to scroll back to top) -->
                    <div style="background: #F8FAFC; border-top: 1px solid var(--dftm-border); padding: 12px 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; border-radius: 0 0 6px 6px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span style="font-weight: 700; font-size: 0.85rem; color: var(--dftm-navy);">
                                <i class="bi bi-plus-square-fill" style="color: var(--dftm-accent);"></i> Add Rows (Ilalim):
                            </span>
                            <button type="button" class="btn btn-primary btn-sm btn-add-row-bottom" data-qty="1" style="font-weight: 700;">
                                <i class="bi bi-plus-circle"></i> +1 Row
                            </button>
                            <button type="button" class="btn btn-outline btn-sm btn-add-row-bottom" data-qty="5">
                                +5 Rows
                            </button>
                            <button type="button" class="btn btn-outline btn-sm btn-add-row-bottom" data-qty="10">
                                +10 Rows
                            </button>
                            <button type="button" class="btn btn-outline btn-sm btn-add-row-bottom" data-qty="50">
                                +50 Rows
                            </button>
                            <button type="button" class="btn btn-outline btn-sm btn-add-row-bottom" data-qty="100">
                                +100 Rows
                            </button>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.82rem; color: var(--dftm-slate);">
                                Kabuuang Rows: <strong id="bottomTotalRowsBadge" style="color: var(--dftm-navy); font-size: 0.9rem;">0</strong>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-group" style="margin-top: 18px;">
                    <label class="form-label">Transmittal Notes</label>
                    <textarea name="notes" class="form-control transmittal-header-input" rows="2" placeholder="Optional notes">{{ old('notes', $transmittal->notes) }}</textarea>
                </div>
            </div>

            <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 0.85rem; color: var(--dftm-slate);">
                    <i class="bi bi-info-circle"></i> I-click ang <strong>Save Changes</strong> upang ma-save ang lahat ng
                    na-encode na rows sa database.
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-primary" id="btnFooterSave">
                        <i class="bi bi-save-fill"></i> Save Changes
                    </button>
                    <a href="{{ route('admin.incoming.index') }}" class="btn btn-outline">
                        Cancel / Back to List
                    </a>
                </div>
            </div>
        </div>
    </form>

    <!-- Duplicate & Serial Status Inspector Modal -->
    <div class="lookup-modal" id="serialInspectorModal">
        <div class="lookup-modal-content">
            <div
                style="background: #00205B; color: #FFFFFF; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between;">
                <div style="font-weight: 700; font-size: 1rem; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-info-circle-fill" style="color: #38BDF8;"></i> Serial Number Status & History
                </div>
                <button type="button" id="btnCloseInspectorModal"
                    style="background: transparent; border: none; color: #FFFFFF; font-size: 1.2rem; cursor: pointer;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div style="padding: 20px; max-height: 520px; overflow-y: auto;">
                <div id="inspectorLoading" style="display: none; text-align: center; padding: 24px;">
                    <i class="bi bi-arrow-repeat spin-icon" style="font-size: 2rem; color: #00205B;"></i>
                    <div style="margin-top: 8px; font-weight: 600;">Searching system database...</div>
                </div>

                <div id="inspectorContent">
                    <!-- Dynamic details will be populated here -->
                </div>
            </div>

            <div
                style="background: #F8FAFC; border-top: 1px solid var(--dftm-border); padding: 12px 20px; text-align: right;">
                <button type="button" class="btn btn-outline btn-sm" id="btnCloseInspectorFooter">Close</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkDuplicateUrl = '{{ route('admin.incoming.checkDuplicate') }}';
            const searchSerialUrl = '{{ route('admin.incoming.searchSerial') }}';
            const updateModelAllUrl = '{{ route('admin.incoming.updateModelAll', $transmittal->id) }}';
            const saveItemUrl = '{{ route('admin.incoming.saveItem', $transmittal->id) }}';
            const getItemsUrl = '{{ route('admin.incoming.items', $transmittal->id) }}';
            const deleteItemBaseUrl = '{{ url('/admin/incoming/' . $transmittal->id . '/item') }}';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;
            const container = document.getElementById('subtableRows');
            const totalUnitsCount = document.getElementById('totalUnitsCount');
            const btnGenerateCustomRows = document.getElementById('btnGenerateCustomRows');
            const customRowQtyInput = document.getElementById('customRowQtyInput');
            const btnLiveAddSingleRow = document.getElementById('btnLiveAddSingleRow');
            const modal = document.getElementById('serialInspectorModal');
            const btnCloseInspectorModal = document.getElementById('btnCloseInspectorModal');
            const btnCloseInspectorFooter = document.getElementById('btnCloseInspectorFooter');
            const inspectorLoading = document.getElementById('inspectorLoading');
            const inspectorContent = document.getElementById('inspectorContent');
            const quickSerialSearchInput = document.getElementById('quickSerialSearchInput');
            const btnSearchSerialModal = document.getElementById('btnSearchSerialModal');
            const headerBrandInput = document.getElementById('headerBrandInput');
            const headerModelInput = document.getElementById('headerModelInput');
            const editIncomingForm = document.getElementById('editIncomingForm');
            const deletedItemIds = new Set();

            // --- REALTIME SCANNER DOCK CONSTANTS & STATE ---
            const dockTargetItemNo = document.getElementById('dockTargetItemNo');
            const dockSerialInput = document.getElementById('dockSerialInput');
            const dockMacInput = document.getElementById('dockMacInput');
            const btnDockClearSerial = document.getElementById('btnDockClearSerial');
            const btnDockInstantSave = document.getElementById('btnDockInstantSave');
            const dockPersonalCountText = document.getElementById('dockPersonalCountText');
            const dockSessionCountText = document.getElementById('dockSessionCountText');
            const dockTotalCountText = document.getElementById('dockTotalCountText');
            const dockSyncStatusText = document.getElementById('dockSyncStatusText');
            const dockSyncStatusBadge = document.getElementById('dockSyncStatusBadge');
            const dockScanFlashIndicator = document.getElementById('dockScanFlashIndicator');
            const dockActiveModelDisplay = document.getElementById('dockActiveModelDisplay');
            const dockActiveBrandDisplay = document.getElementById('dockActiveBrandDisplay');
            const chkDockSerialOnly = document.getElementById('chkDockSerialOnly');
            const chkDockKeepFocus = document.getElementById('chkDockKeepFocus');

            let personalSessionScans = 0;
            let isDockSaving = false;
            let isPolling = false;

            // --- WEB AUDIO SYNTHESIZER FOR SCANNER ---
            let soundEnabled = localStorage.getItem('incoming_sound_enabled') !== 'false';
            const btnAudioToggle = document.getElementById('btnAudioToggle');
            const audioCtx = (window.AudioContext || window.webkitAudioContext) ? new(window.AudioContext || window.webkitAudioContext)() : null;

            function updateAudioButtonUI() {
                if (!btnAudioToggle) return;
                if (soundEnabled) {
                    btnAudioToggle.innerHTML = '<i class="bi bi-volume-up-fill" id="audioIcon"></i> Sound: ON';
                    btnAudioToggle.style.color = '#059669';
                    btnAudioToggle.style.borderColor = '#A7F3D0';
                    btnAudioToggle.style.background = '#ECFDF5';
                } else {
                    btnAudioToggle.innerHTML = '<i class="bi bi-volume-mute-fill" id="audioIcon"></i> Sound: OFF';
                    btnAudioToggle.style.color = '#64748B';
                    btnAudioToggle.style.borderColor = '#CBD5E1';
                    btnAudioToggle.style.background = '#F8FAFC';
                }
            }
            updateAudioButtonUI();

            if (btnAudioToggle) {
                btnAudioToggle.addEventListener('click', function() {
                    soundEnabled = !soundEnabled;
                    localStorage.setItem('incoming_sound_enabled', soundEnabled);
                    updateAudioButtonUI();
                    if (soundEnabled) soundSuccess();
                });
            }

            function playTone(freq, type, duration, delay = 0) {
                if (!soundEnabled || !audioCtx) return;
                try {
                    if (audioCtx.state === 'suspended') audioCtx.resume();
                    setTimeout(() => {
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.type = type;
                        osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
                        gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + duration);
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.start();
                        osc.stop(audioCtx.currentTime + duration);
                    }, delay);
                } catch (e) {
                    console.warn(e);
                }
            }

            function soundSuccess() {
                playTone(880, 'sine', 0.08, 0);
                playTone(1320, 'sine', 0.12, 60);
            }

            function soundDuplicate() {
                playTone(440, 'triangle', 0.15, 0);
                playTone(440, 'triangle', 0.15, 120);
                playTone(330, 'triangle', 0.22, 240);
            }

            function soundError() {
                playTone(220, 'sawtooth', 0.25, 0);
            }

            // --- MODEL FOLDERS SYSTEM ---
            const knownModels = new Set();
            const initialHeaderModel = headerModelInput?.value.trim() || '{{ $transmittal->model }}';
            if (initialHeaderModel) {
                knownModels.add(initialHeaderModel);
            }

            // Read models already present in existing rows
            container.querySelectorAll('.subtable-row').forEach(r => {
                const m = r.querySelector('.row-model')?.value.trim();
                if (m) knownModels.add(m);
            });

            // Active folder: first existing model (no "Lahat / All")
            const allKnownModelsList = Array.from(knownModels);
            let activeModelFilter = allKnownModelsList.length > 0 ? allKnownModelsList[0] : (initialHeaderModel || '');

            const modelFoldersNav = document.getElementById('modelFoldersNav');
            const activeModelLabel = document.getElementById('activeModelLabel');
            const activeModelBadge = document.getElementById('activeModelBadge');

            function escapeHtml(str) {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function getModelCounts() {
                const counts = {};
                knownModels.forEach(m => {
                    counts[m] = 0;
                });

                const rows = container.querySelectorAll('.subtable-row');
                rows.forEach(r => {
                    const sn = r.querySelector('.row-sn')?.value.trim();
                    const mac = r.querySelector('.row-mac')?.value.trim();
                    const itemId = r.querySelector('.row-item-id')?.value;
                    const m = r.querySelector('.row-model')?.value.trim();

                    if (sn || mac || itemId) {
                        if (m) {
                            counts[m] = (counts[m] || 0) + 1;
                        }
                    }
                });

                return counts;
            }

            function renderModelFolderTabs() {
                if (!modelFoldersNav) return;

                // Dynamically include any row model that exists
                container.querySelectorAll('.subtable-row').forEach(r => {
                    const m = r.querySelector('.row-model')?.value.trim();
                    if (m && !knownModels.has(m)) {
                        knownModels.add(m);
                    }
                });

                if (!activeModelFilter && knownModels.size > 0) {
                    activeModelFilter = Array.from(knownModels)[0];
                }

                const counts = getModelCounts();
                modelFoldersNav.innerHTML = '';

                // Only render folders for models that exist (Walang "Lahat / All", kung ano lang nandon)
                knownModels.forEach(modelName => {
                    if (!modelName) return;
                    const count = counts[modelName] || 0;
                    const isActive = (activeModelFilter.toLowerCase() === modelName.toLowerCase());
                    const tab = createFolderTabElement(modelName, modelName, count, isActive);
                    modelFoldersNav.appendChild(tab);
                });

                // Dashed "+ Add Folder" button tab inside nav
                const addTabBtn = document.createElement('button');
                addTabBtn.type = 'button';
                addTabBtn.className = 'btn-add-model-folder-tab';
                addTabBtn.title = 'Magdagdag ng panibagong Model Folder';
                addTabBtn.style.cssText = `
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 7px 14px;
                    background: #F8FAFC;
                    color: var(--dftm-navy);
                    border: 1.5px dashed #3B82F6;
                    border-radius: 8px;
                    font-size: 0.82rem;
                    font-weight: 700;
                    cursor: pointer;
                    transition: all 0.2s ease;
                `;
                addTabBtn.innerHTML = `
                    <i class="bi bi-folder-plus" style="color: #2563EB; font-size: 1rem;"></i>
                    <span>+ Add Folder</span>
                `;
                addTabBtn.addEventListener('mouseenter', () => {
                    addTabBtn.style.background = '#EFF6FF';
                    addTabBtn.style.borderColor = '#1D4ED8';
                });
                addTabBtn.addEventListener('mouseleave', () => {
                    addTabBtn.style.background = '#F8FAFC';
                    addTabBtn.style.borderColor = '#3B82F6';
                });
                addTabBtn.addEventListener('click', promptAddNewModelFolder);
                modelFoldersNav.appendChild(addTabBtn);

                // Update active badge display
                if (activeModelLabel) {
                    const count = counts[activeModelFilter] || 0;
                    activeModelLabel.innerHTML = `${escapeHtml(activeModelFilter || 'Walang Model')} <span style="opacity: 0.85;">(${count} units)</span>`;
                    if (activeModelBadge) {
                        activeModelBadge.style.background = '#FEF3C7';
                        activeModelBadge.style.borderColor = '#FCD34D';
                        activeModelBadge.style.color = '#92400E';
                    }
                }
            }

            function createFolderTabElement(modelKey, labelText, count, isActive) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `model-folder-tab ${isActive ? 'active' : ''}`;
                
                if (isActive) {
                    btn.style.cssText = `
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        padding: 7px 16px;
                        background: linear-gradient(135deg, #00205B 0%, #1E40AF 100%);
                        color: #FFFFFF;
                        border: 2px solid #2563EB;
                        border-radius: 8px;
                        font-size: 0.82rem;
                        font-weight: 700;
                        cursor: pointer;
                        box-shadow: 0 3px 8px rgba(30, 64, 175, 0.3);
                        transition: all 0.2s ease;
                    `;
                } else {
                    btn.style.cssText = `
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        padding: 7px 16px;
                        background: #F8FAFC;
                        color: #334155;
                        border: 1.5px solid #CBD5E1;
                        border-radius: 8px;
                        font-size: 0.82rem;
                        font-weight: 600;
                        cursor: pointer;
                        transition: all 0.2s ease;
                    `;
                }

                const folderIcon = isActive
                    ? '<i class="bi bi-folder2-open" style="color: #FBBF24; font-size: 1.1rem;"></i>'
                    : '<i class="bi bi-folder-fill" style="color: #F59E0B; font-size: 1.05rem;"></i>';

                const badgeStyle = isActive
                    ? 'background: rgba(255, 255, 255, 0.25); color: #FFFFFF;'
                    : 'background: #E2E8F0; color: #475569;';

                btn.innerHTML = `
                    ${folderIcon}
                    <span>${escapeHtml(labelText)}</span>
                    <span style="${badgeStyle} font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 12px; margin-left: 2px;">
                        ${count}
                    </span>
                `;

                // If empty folder and there are other folders, show delete button
                if (count === 0 && knownModels.size > 1) {
                    const delFolderBtn = document.createElement('span');
                    delFolderBtn.title = `Tanggalin ang folder na "${modelKey}" (walang laman)`;
                    delFolderBtn.style.cssText = `
                        margin-left: 6px;
                        color: ${isActive ? 'rgba(255,255,255,0.75)' : '#94A3B8'};
                        cursor: pointer;
                        padding: 1px 4px;
                        border-radius: 4px;
                        display: inline-flex;
                        align-items: center;
                        font-size: 0.85rem;
                        transition: color 0.15s;
                    `;
                    delFolderBtn.innerHTML = '<i class="bi bi-x-circle-fill"></i>';
                    delFolderBtn.addEventListener('mouseenter', () => {
                        delFolderBtn.style.color = '#EF4444';
                    });
                    delFolderBtn.addEventListener('mouseleave', () => {
                        delFolderBtn.style.color = isActive ? 'rgba(255,255,255,0.75)' : '#94A3B8';
                    });
                    delFolderBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        removeEmptyModelFolder(modelKey);
                    });
                    btn.appendChild(delFolderBtn);
                }

                btn.addEventListener('mouseenter', () => {
                    if (!btn.classList.contains('active')) {
                        btn.style.background = '#F1F5F9';
                        btn.style.borderColor = '#94A3B8';
                    }
                });
                btn.addEventListener('mouseleave', () => {
                    if (!btn.classList.contains('active')) {
                        btn.style.background = '#F8FAFC';
                        btn.style.borderColor = '#CBD5E1';
                    }
                });

                btn.addEventListener('click', () => {
                    setActiveModelFolder(modelKey);
                });

                return btn;
            }

            function updateDockActiveModelInfo() {
                if (dockActiveModelDisplay) {
                    dockActiveModelDisplay.textContent = activeModelFilter || headerModelInput?.value.trim() || 'Walang Model';
                }
                if (dockActiveBrandDisplay) {
                    let brandVal = headerBrandInput?.value.trim() || '{{ $transmittal->brand }}' || 'N/A';
                    if (activeModelFilter) {
                        const rowWithModel = Array.from(container.querySelectorAll('.subtable-row')).find(r => {
                            const m = r.querySelector('.row-model')?.value.trim();
                            return m && m.toLowerCase() === activeModelFilter.toLowerCase();
                        });
                        if (rowWithModel) {
                            const b = rowWithModel.querySelector('.row-brand')?.value.trim();
                            if (b) brandVal = b;
                        }
                    }
                    dockActiveBrandDisplay.textContent = brandVal;
                }
            }

            function setActiveModelFolder(modelKey) {
                activeModelFilter = modelKey;
                applyModelFilterToRows();
                renderModelFolderTabs();
                updateDockActiveModelInfo();
                if (chkDockKeepFocus && chkDockKeepFocus.checked && dockSerialInput) {
                    dockSerialInput.focus();
                } else {
                    focusFirstVisibleRow();
                }
            }

            // Prompt user to add a new model folder via SweetAlert
            function promptAddNewModelFolder() {
                const currentBrand = headerBrandInput?.value.trim() || '{{ $transmittal->brand }}' || '';

                Swal.fire({
                    title: '<div style="font-size: 1.15rem; font-weight: 800; color: #00205B;"><i class="bi bi-folder-plus" style="color: #F59E0B; margin-right: 6px;"></i> Magdagdag ng Model Folder</div>',
                    html: `
                        <div style="text-align: left; font-size: 0.85rem; color: #334155;">
                            <p style="margin-bottom: 14px; color: #64748B;">
                                Ilagay ang pangalan ng Model para makagawa ng panibagong folder at scan rows para sa mga units nito:
                            </p>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; font-weight: 700; font-size: 0.8rem; margin-bottom: 4px; color: #00205B;">Model Name *</label>
                                <input id="swalNewModelName" class="swal2-input" placeholder="Halimbawa: HG6245D, EG8145V5, ZXHN F670L" style="margin: 0; width: 100%; box-sizing: border-box; font-size: 0.9rem; font-weight: 700; text-transform: uppercase;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; font-weight: 700; font-size: 0.8rem; margin-bottom: 4px; color: #00205B;">Brand (Optional)</label>
                                <input id="swalNewModelBrand" class="swal2-input" value="${escapeHtml(currentBrand)}" placeholder="Halimbawa: FIBERHOME, HUAWEI, ZTE" style="margin: 0; width: 100%; box-sizing: border-box; font-size: 0.9rem; text-transform: uppercase;">
                            </div>
                            <div>
                                <label style="display: block; font-weight: 700; font-size: 0.8rem; margin-bottom: 4px; color: #00205B;">Bilang ng Blank Scan Rows na Ihahanda</label>
                                <input type="number" id="swalNewModelRows" class="swal2-input" value="20" min="1" max="500" style="margin: 0; width: 100%; box-sizing: border-box; font-size: 0.9rem; text-align: center; font-weight: 700;">
                                <small style="color: #64748B; font-size: 0.75rem;">(Maaari ring magdagdag ng karagdagang rows mamaya habang nag-i-scan)</small>
                            </div>
                        </div>
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-folder-check"></i> Lumikha ng Folder',
                    cancelButtonText: 'Kanselahin',
                    confirmButtonColor: '#00205B',
                    cancelButtonColor: '#64748B',
                    didOpen: () => {
                        const input = document.getElementById('swalNewModelName');
                        if (input) input.focus();
                    },
                    preConfirm: () => {
                        const modelName = document.getElementById('swalNewModelName')?.value.trim();
                        const brandName = document.getElementById('swalNewModelBrand')?.value.trim();
                        const rowsCount = parseInt(document.getElementById('swalNewModelRows')?.value, 10) || 20;

                        if (!modelName) {
                            Swal.showValidationMessage('Kailangan ilagay ang Model Name!');
                            return false;
                        }

                        return { modelName, brandName, rowsCount };
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        addNewModelFolder(result.value.modelName, result.value.brandName, result.value.rowsCount);
                    }
                });
            }

            // Create new model folder and generate initial rows
            function addNewModelFolder(modelName, brandName, rowsCount) {
                const cleanModel = modelName.trim().toUpperCase();
                const cleanBrand = (brandName || headerBrandInput?.value || '{{ $transmittal->brand }}' || '').trim().toUpperCase();
                const qty = Math.max(1, parseInt(rowsCount, 10) || 20);

                // Add to knownModels
                knownModels.add(cleanModel);

                // If header model is currently empty, set it
                if (headerModelInput && !headerModelInput.value.trim()) {
                    headerModelInput.value = cleanModel;
                }

                // Set as active model folder
                activeModelFilter = cleanModel;

                // Check how many empty rows already exist for this model
                let existingEmptyForThisModel = 0;
                container.querySelectorAll('.subtable-row').forEach(r => {
                    const m = r.querySelector('.row-model')?.value.trim().toUpperCase();
                    const sn = r.querySelector('.row-sn')?.value.trim();
                    const mac = r.querySelector('.row-mac')?.value.trim();
                    if (m === cleanModel && !sn && !mac) {
                        existingEmptyForThisModel++;
                    }
                });

                const rowsToAdd = Math.max(0, qty - existingEmptyForThisModel);

                if (rowsToAdd > 0) {
                    const currentRowsCount = container.querySelectorAll('.subtable-row').length;
                    const fragment = document.createDocumentFragment();
                    const activeEncoderSelect = document.getElementById('activeEncoderSelect');
                    const activeEncId = activeEncoderSelect?.value || '{{ auth()->id() }}';
                    const activeEncName = activeEncoderSelect?.options[activeEncoderSelect.selectedIndex]?.getAttribute('data-name') || '{{ auth()->user()->name }}';

                    for (let i = 0; i < rowsToAdd; i++) {
                        const rowDiv = document.createElement('div');
                        rowDiv.className = 'subtable-row';
                        rowDiv.style.cssText = 'grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px;';

                        rowDiv.innerHTML = `
                            <input type="hidden" name="item_id[]" class="row-item-id" value="">
                            <input type="hidden" name="row_encoded_by[]" class="row-encoded-by" value="${activeEncId}">
                            <div class="subtable-row-num">${currentRowsCount + i + 1}</div>
                            <div>
                                <input type="text" name="serial_number[]" class="form-control mono row-sn" placeholder="Scan Serial Number">
                            </div>
                            <div>
                                <input type="text" name="mac_address[]" class="form-control mono row-mac" placeholder="Scan MAC Address">
                            </div>
                            <div>
                                <input type="text" name="row_model[]" class="form-control row-model" value="${escapeHtml(cleanModel)}" placeholder="Model">
                            </div>
                            <div>
                                <input type="text" name="row_brand[]" list="brandSuggestions" class="form-control row-brand" value="${escapeHtml(cleanBrand)}" placeholder="Brand">
                            </div>
                            <div style="display: flex; align-items: center; justify-content: center;">
                                <span class="badge" style="background: #F1F5F9; color: #334155; font-size: 0.72rem; font-weight: 700; border: 1px solid #E2E8F0; width: 100%; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; display: block; text-align: center;" title="Encoded by ${escapeHtml(activeEncName)}">
                                    <i class="bi bi-person"></i> <span class="row-encoder-name">${escapeHtml(activeEncName)}</span>
                                </span>
                            </div>
                            <div class="row-status-indicator" style="display: flex; align-items: center; justify-content: center; font-size: 0.9rem;"></div>
                            <div style="display: flex; align-items: center; justify-content: center;">
                                <button type="button" class="btn btn-outline btn-icon btn-remove-row" title="Delete Row" style="color: #DC2626; border-color: #FECACA;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        `;
                        attachRowListeners(rowDiv);
                        fragment.appendChild(rowDiv);
                    }
                    container.appendChild(fragment);
                }

                // Apply filter, update display, and focus
                applyModelFilterToRows();
                updateRowNumbersAndCount();
                renderModelFolderTabs();
                focusFirstVisibleRow();

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `Model Folder "${cleanModel}" naidagdag na!`,
                    text: `Nakahanda na ang ${qty} scan rows para sa ${cleanModel}.`,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }

            // Remove empty model folder
            function removeEmptyModelFolder(modelKey) {
                Swal.fire({
                    title: 'Tanggalin ang Model Folder?',
                    html: `Sigurado ka bang nais mong tanggalin ang Model Folder <strong>"${escapeHtml(modelKey)}"</strong>?<br><small style="color: #64748B;">Mabubura rin ang mga hindi pa nagagamit na blankong scan rows nito.</small>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Oo, tanggalin',
                    cancelButtonText: 'Kanselahin',
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#64748B'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Remove blank rows belonging to this model
                        container.querySelectorAll('.subtable-row').forEach(r => {
                            const m = r.querySelector('.row-model')?.value.trim();
                            const sn = r.querySelector('.row-sn')?.value.trim();
                            const mac = r.querySelector('.row-mac')?.value.trim();
                            const itemId = r.querySelector('.row-item-id')?.value;
                            if (m && m.toLowerCase() === modelKey.toLowerCase() && !sn && !mac && !itemId) {
                                r.remove();
                            }
                        });

                        knownModels.delete(modelKey);

                        // Switch to remaining model
                        const remaining = Array.from(knownModels);
                        if (activeModelFilter.toLowerCase() === modelKey.toLowerCase()) {
                            activeModelFilter = remaining.length > 0 ? remaining[0] : '';
                        }

                        applyModelFilterToRows();
                        updateRowNumbersAndCount();
                        renderModelFolderTabs();
                        focusFirstVisibleRow();

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'info',
                            title: `Model Folder "${modelKey}" tinanggal na.`,
                            showConfirmButton: false,
                            timer: 2500
                        });
                    }
                });
            }

            function applyModelFilterToRows() {
                const rows = container.querySelectorAll('.subtable-row');

                rows.forEach(r => {
                    const rowModelInput = r.querySelector('.row-model');
                    const rowModel = rowModelInput ? rowModelInput.value.trim() : '';

                    if (!activeModelFilter) {
                        r.style.display = 'grid';
                    } else if (rowModel.toLowerCase() === activeModelFilter.toLowerCase()) {
                        r.style.display = 'grid';
                    } else {
                        r.style.display = 'none';
                    }
                });

                // Renumber only visible rows sequentially
                let visibleIndex = 1;
                rows.forEach(r => {
                    if (r.style.display !== 'none') {
                        const num = r.querySelector('.subtable-row-num');
                        if (num) num.textContent = visibleIndex++;
                    }
                });
            }

            function focusFirstVisibleRow() {
                const rows = container.querySelectorAll('.subtable-row');
                for (let r of rows) {
                    if (r.style.display !== 'none') {
                        const sn = r.querySelector('.row-sn');
                        if (sn && !sn.value.trim()) {
                            sn.focus();
                            sn.select();
                            break;
                        }
                    }
                }
                // Walang kusa/extra blank rows na idinadagdag - kung ano lang yung nandon
            }

            // Sync header Brand change to all rows
            if (headerBrandInput) {
                headerBrandInput.addEventListener('input', function() {
                    const val = this.value;
                    container.querySelectorAll('.row-brand').forEach(input => {
                        input.value = val;
                    });
                });
            }

            // When header Model input changes, register it in known models
            if (headerModelInput) {
                headerModelInput.addEventListener('input', function() {
                    const val = this.value.trim();
                    if (val) {
                        knownModels.add(val);
                        renderModelFolderTabs();
                    }
                });
            }

            // Listen to row model changes: register new models & update counts
            container.addEventListener('input', function(e) {
                if (e.target && e.target.classList.contains('row-model')) {
                    const val = e.target.value.trim();
                    if (val && !knownModels.has(val)) {
                        knownModels.add(val);
                    }
                    renderModelFolderTabs();
                }
            });

            // Ensure all rows are gathered into JSON on form submit to prevent PHP max_input_vars truncation
            let isSubmitting = false;
            if (editIncomingForm) {
                editIncomingForm.addEventListener('submit', function(e) {
                    if (isSubmitting) return;

                    const rows = container.querySelectorAll('.subtable-row');
                    const itemsData = [];
                    let unconfirmedDupCount = 0;
                    const currentActiveEncId = document.getElementById('activeEncoderSelect')?.value || '{{ auth()->id() }}';

                    rows.forEach((r, idx) => {
                        const itemId = r.querySelector('.row-item-id')?.value || null;
                        const sn = r.querySelector('.row-sn')?.value.trim() || null;
                        const mac = r.querySelector('.row-mac')?.value.trim() || null;
                        const model = r.querySelector('.row-model')?.value.trim() || null;
                        const brand = r.querySelector('.row-brand')?.value.trim() || null;
                        const encBy = r.querySelector('.row-encoded-by')?.value || currentActiveEncId;
                        const isConfirmedDup = r.classList.contains('is-confirmed-duplicate');

                        if (r.classList.contains('row-duplicate') && !isConfirmedDup) {
                            unconfirmedDupCount++;
                        }

                        if (itemId || sn || mac) {
                            itemsData.push({
                                id: itemId,
                                item_no: idx + 1,
                                serial_number: sn,
                                mac_address: mac,
                                model: model,
                                brand: brand,
                                encoded_by: encBy,
                                is_allowed_duplicate: isConfirmedDup
                            });
                        }
                    });

                    if (unconfirmedDupCount > 0) {
                        e.preventDefault();
                        soundDuplicate();
                        Swal.fire({
                            icon: 'warning',
                            title: '<span style="color: #DC2626; font-weight: 800;"><i class="bi bi-exclamation-triangle-fill"></i> May Duplicate Serials!</span>',
                            html: `
                                <div style="text-align: left; font-size: 0.9rem;">
                                    May <strong>${unconfirmedDupCount}</strong> row(s) na minarkahang duplicate na hindi pa nakukumpirma.<br><br>
                                    Nais mo bang <strong>i-save pa rin ang mga ito bilang Return/Re-entry Units</strong>, o suriin muna ang listahan?
                                </div>
                            `,
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: '<i class="bi bi-check2-circle"></i> I-save pa rin Lahat (Allow All)',
                            denyButtonText: '<i class="bi bi-pencil"></i> Suriin / Ayusin (Review)',
                            cancelButtonText: 'Kanselahin',
                            confirmButtonColor: '#2563EB',
                            denyButtonColor: '#DC2626'
                        }).then(res => {
                            if (res.isConfirmed) {
                                isSubmitting = true;
                                itemsData.forEach(it => it.is_allowed_duplicate = true);
                                document.getElementById('itemsJsonInput').value = JSON.stringify(itemsData);
                                const deletedJsonInput = document.getElementById('deletedItemIdsJsonInput');
                                if (deletedJsonInput) {
                                    deletedJsonInput.value = JSON.stringify(Array.from(deletedItemIds));
                                }
                                rows.forEach(r => r.style.display = 'grid');
                                showSavingIndicator(itemsData.length);
                                // Disable subtable row inputs so browser only submits clean items_json without PHP max_input_vars truncation
                                container.querySelectorAll('input').forEach(inp => inp.disabled = true);
                                editIncomingForm.submit();
                            }
                        });
                        return;
                    }

                    isSubmitting = true;
                    // Unhide all rows
                    rows.forEach(r => r.style.display = 'grid');

                    // Store clean JSON array (completely immune to PHP max_input_vars limit)
                    document.getElementById('itemsJsonInput').value = JSON.stringify(itemsData);
                    const deletedJsonInput = document.getElementById('deletedItemIdsJsonInput');
                    if (deletedJsonInput) {
                        deletedJsonInput.value = JSON.stringify(Array.from(deletedItemIds));
                    }
                    showSavingIndicator(itemsData.length);

                    // Disable subtable row inputs so browser only submits clean items_json without PHP max_input_vars truncation
                    container.querySelectorAll('input').forEach(inp => inp.disabled = true);
                });
            }

            function showSavingIndicator(count) {
                Swal.fire({
                    title: 'Saving Changes...',
                    html: `Sine-save ang <strong>${count}</strong> units sa transmittal database.<br><small style="color: #64748B;">Pakiantay sandali habang ina-update ang records...</small>`,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            // Update row numbers and calculate total filled units count & duplicate check
            function updateRowNumbersAndCount() {
                const rows = container.querySelectorAll('.subtable-row');
                let count = 0;
                const serialMap = {};
                let visibleIndex = 1;

                rows.forEach(r => {
                    const sn = r.querySelector('.row-sn')?.value.trim();
                    const mac = r.querySelector('.row-mac')?.value.trim();
                    if (sn || mac) {
                        count++;
                    }
                    if (sn) {
                        serialMap[sn] = (serialMap[sn] || 0) + 1;
                    }

                    if (r.style.display !== 'none') {
                        const num = r.querySelector('.subtable-row-num');
                        if (num) num.textContent = visibleIndex++;
                    }
                });

                rows.forEach(r => {
                    const snInput = r.querySelector('.row-sn');
                    const statusIndicator = r.querySelector('.row-status-indicator');
                    const sn = snInput?.value.trim();

                    if (r.classList.contains('is-confirmed-duplicate')) {
                        r.classList.remove('row-duplicate');
                        if (statusIndicator) {
                            statusIndicator.innerHTML = '<span class="badge" style="font-size: 0.65rem; background: #2563EB; color: #FFF; padding: 2px 5px;" title="Confirmed Return/Re-entry Unit">RETURN</span>';
                        }
                    } else if (sn && serialMap[sn] > 1) {
                        r.classList.add('row-duplicate');
                        if (statusIndicator) {
                            statusIndicator.innerHTML = '<span class="badge badge-ber" style="font-size: 0.65rem; padding: 2px 5px;" title="Duplicate serial on this page">DUP</span>';
                        }
                    } else {
                        r.classList.remove('row-duplicate');
                        if (statusIndicator) {
                            const hasSn = sn && sn.length > 0;
                            statusIndicator.innerHTML = hasSn ? '<i class="bi bi-check-lg" style="color: #10B981; font-weight: 800;"></i>' : '';
                        }
                    }
                });

                if (totalUnitsCount) {
                    totalUnitsCount.textContent = count;
                }

                const bottomTotalRowsBadge = document.getElementById('bottomTotalRowsBadge');
                if (bottomTotalRowsBadge) {
                    bottomTotalRowsBadge.textContent = rows.length;
                }

                renderModelFolderTabs();
            }

            // Create a row DOM element purely client-side
            function createBlankRowElement(itemNo) {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'subtable-row';
                rowDiv.style.cssText = 'grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px;';

                let brandVal = headerBrandInput?.value || '{{ $transmittal->brand }}';
                if (activeModelFilter) {
                    const rowWithModel = Array.from(container.querySelectorAll('.subtable-row')).find(r => {
                        const m = r.querySelector('.row-model')?.value.trim();
                        return m && m.toLowerCase() === activeModelFilter.toLowerCase();
                    });
                    if (rowWithModel) {
                        const b = rowWithModel.querySelector('.row-brand')?.value.trim();
                        if (b) brandVal = b;
                    }
                }

                const modelVal = (activeModelFilter && activeModelFilter !== 'ALL')
                    ? activeModelFilter
                    : (headerModelInput?.value || '{{ $transmittal->model }}');

                const activeEncoderSelect = document.getElementById('activeEncoderSelect');
                const activeEncId = activeEncoderSelect?.value || '{{ auth()->id() }}';
                const activeEncName = activeEncoderSelect?.options[activeEncoderSelect.selectedIndex]?.getAttribute('data-name') || '{{ auth()->user()->name }}';

                rowDiv.innerHTML = `
                    <input type="hidden" name="item_id[]" class="row-item-id" value="">
                    <input type="hidden" name="row_encoded_by[]" class="row-encoded-by" value="${activeEncId}">
                    <div class="subtable-row-num">${itemNo}</div>
                    <div>
                        <input type="text" name="serial_number[]" class="form-control mono row-sn" placeholder="Scan Serial Number">
                    </div>
                    <div>
                        <input type="text" name="mac_address[]" class="form-control mono row-mac" placeholder="Scan MAC Address">
                    </div>
                    <div>
                        <input type="text" name="row_model[]" class="form-control row-model" value="${escapeHtml(modelVal)}" placeholder="Model">
                    </div>
                    <div>
                        <input type="text" name="row_brand[]" list="brandSuggestions" class="form-control row-brand" value="${escapeHtml(brandVal)}" placeholder="Brand">
                    </div>
                    <div style="display: flex; align-items: center; justify-content: center;">
                        <span class="badge" style="background: #F1F5F9; color: #334155; font-size: 0.72rem; font-weight: 700; border: 1px solid #E2E8F0; width: 100%; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; display: block; text-align: center;" title="Encoded by ${escapeHtml(activeEncName)}">
                            <i class="bi bi-person"></i> <span class="row-encoder-name">${escapeHtml(activeEncName)}</span>
                        </span>
                    </div>
                    <div class="row-status-indicator" style="display: flex; align-items: center; justify-content: center; font-size: 0.9rem;"></div>
                    <div style="display: flex; align-items: center; justify-content: center;">
                        <button type="button" class="btn btn-outline btn-icon btn-remove-row" title="Delete Row" style="color: #DC2626; border-color: #FECACA;">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;

                return rowDiv;
            }

            // Create row DOM element from item data (real-time or existing item)
            function createRowFromItem(itemData) {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'subtable-row';
                rowDiv.setAttribute('data-item-id', itemData.id || '');
                rowDiv.setAttribute('data-item-no', itemData.item_no || '');
                rowDiv.style.cssText = 'grid-template-columns: 40px 2fr 2fr 1.2fr 1.1fr 1.1fr 30px 40px; gap: 8px;';

                const snVal = itemData.serial_number || '';
                const macVal = itemData.mac_address || '';
                const modelVal = itemData.model || headerModelInput?.value.trim() || '{{ $transmittal->model }}';
                const brandVal = itemData.brand || headerBrandInput?.value.trim() || '{{ $transmittal->brand }}';
                const encId = itemData.encoded_by || '{{ auth()->id() }}';
                const encName = itemData.encoder_name || 'Staff';
                const statusHtml = snVal ? '<i class="bi bi-check-lg" style="color: #10B981; font-weight: 800;"></i>' : '';

                rowDiv.innerHTML = `
                    <input type="hidden" name="item_id[]" class="row-item-id" value="${itemData.id || ''}">
                    <input type="hidden" name="row_encoded_by[]" class="row-encoded-by" value="${encId}">
                    <div class="subtable-row-num">${itemData.item_no || ''}</div>
                    <div>
                        <input type="text" name="serial_number[]" class="form-control mono row-sn" value="${escapeHtml(snVal)}" placeholder="Scan Serial Number">
                    </div>
                    <div>
                        <input type="text" name="mac_address[]" class="form-control mono row-mac" value="${escapeHtml(macVal)}" placeholder="Scan MAC Address">
                    </div>
                    <div>
                        <input type="text" name="row_model[]" class="form-control row-model" value="${escapeHtml(modelVal)}" placeholder="Model">
                    </div>
                    <div>
                        <input type="text" name="row_brand[]" list="brandSuggestions" class="form-control row-brand" value="${escapeHtml(brandVal)}" placeholder="Brand">
                    </div>
                    <div style="display: flex; align-items: center; justify-content: center;">
                        <span class="badge" style="background: #F1F5F9; color: #334155; font-size: 0.72rem; font-weight: 700; border: 1px solid #E2E8F0; width: 100%; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; display: block; text-align: center;" title="Encoded by ${escapeHtml(encName)}">
                            <i class="bi bi-person"></i> <span class="row-encoder-name">${escapeHtml(encName)}</span>
                        </span>
                    </div>
                    <div class="row-status-indicator" style="display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">${statusHtml}</div>
                    <div style="display: flex; align-items: center; justify-content: center;">
                        <button type="button" class="btn btn-outline btn-icon btn-remove-row" title="Delete Row" style="color: #DC2626; border-color: #FECACA;">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;

                attachRowListeners(rowDiv);
                return rowDiv;
            }

            // Real-time synchronization helper: upserts row from server item data without stealing user's cursor
            function upsertRowFromItemData(itemData, isLocalScan = false) {
                if (!itemData || !itemData.id) return;

                let existingRow = container.querySelector(`.subtable-row[data-item-id="${itemData.id}"]`);

                // If not found by id, check if a blank row with matching item_no exists
                if (!existingRow && itemData.item_no) {
                    const candidateRows = container.querySelectorAll('.subtable-row');
                    for (let r of candidateRows) {
                        const rowId = r.querySelector('.row-item-id')?.value;
                        const rowSn = r.querySelector('.row-sn')?.value.trim();
                        const rowMac = r.querySelector('.row-mac')?.value.trim();
                        const rowItemNo = parseInt(r.getAttribute('data-item-no'), 10) || parseInt(r.querySelector('.subtable-row-num')?.textContent.trim(), 10);
                        if (!rowId && !rowSn && !rowMac && rowItemNo === itemData.item_no) {
                            existingRow = r;
                            break;
                        }
                    }
                }

                if (existingRow) {
                    existingRow.setAttribute('data-item-id', itemData.id);
                    existingRow.setAttribute('data-item-no', itemData.item_no);
                    const idInput = existingRow.querySelector('.row-item-id');
                    if (idInput) idInput.value = itemData.id;

                    const snInput = existingRow.querySelector('.row-sn');
                    const macInput = existingRow.querySelector('.row-mac');
                    const modelInput = existingRow.querySelector('.row-model');
                    const brandInput = existingRow.querySelector('.row-brand');
                    const encInput = existingRow.querySelector('.row-encoded-by');
                    const encBadge = existingRow.querySelector('.row-encoder-name');
                    const statusInd = existingRow.querySelector('.row-status-indicator');

                    const isFocusedOnThisRow = (document.activeElement === snInput || document.activeElement === macInput);

                    if (!isFocusedOnThisRow || isLocalScan) {
                        if (snInput && itemData.serial_number !== undefined) snInput.value = itemData.serial_number || '';
                        if (macInput && itemData.mac_address !== undefined) macInput.value = itemData.mac_address || '';
                        if (modelInput && itemData.model) modelInput.value = itemData.model;
                        if (brandInput && itemData.brand) brandInput.value = itemData.brand;
                        if (encInput && itemData.encoded_by) encInput.value = itemData.encoded_by;
                        if (encBadge && itemData.encoder_name) encBadge.textContent = itemData.encoder_name;

                        if (statusInd) {
                            if (itemData.serial_number) {
                                statusInd.innerHTML = '<i class="bi bi-check-lg" style="color: #10B981; font-weight: 800;"></i>';
                            } else {
                                statusInd.innerHTML = '';
                            }
                        }

                        if (isLocalScan) {
                            existingRow.classList.add('flash-save-success');
                            setTimeout(() => existingRow.classList.remove('flash-save-success'), 700);
                        }
                    }
                } else {
                    const newRow = createRowFromItem(itemData);
                    const allRows = Array.from(container.querySelectorAll('.subtable-row'));
                    let inserted = false;
                    for (let r of allRows) {
                        const rNo = parseInt(r.getAttribute('data-item-no'), 10) || parseInt(r.querySelector('.subtable-row-num')?.textContent.trim(), 10) || 0;
                        if (rNo > itemData.item_no) {
                            container.insertBefore(newRow, r);
                            inserted = true;
                            break;
                        }
                    }
                    if (!inserted) {
                        container.appendChild(newRow);
                    }

                    if (isLocalScan) {
                        newRow.classList.add('flash-save-success');
                        setTimeout(() => newRow.classList.remove('flash-save-success'), 700);
                    }
                }

                if (itemData.model && !knownModels.has(itemData.model)) {
                    knownModels.add(itemData.model);
                    renderModelFolderTabs();
                }

                applyModelFilterToRows();
            }

            // Client-side row addition
            function addBlankRows(quantity = 1, autoFocus = false) {
                const currentRowsCount = container.querySelectorAll('.subtable-row').length;
                const fragment = document.createDocumentFragment();

                for (let i = 0; i < quantity; i++) {
                    const rowDiv = createBlankRowElement(currentRowsCount + i + 1);
                    attachRowListeners(rowDiv);
                    fragment.appendChild(rowDiv);
                }

                container.appendChild(fragment);
                updateRowNumbersAndCount();

                if (autoFocus) {
                    const allRows = container.querySelectorAll('.subtable-row');
                    for (let r of allRows) {
                        if (r.style.display !== 'none') {
                            const sn = r.querySelector('.row-sn');
                            if (sn && !sn.value.trim()) {
                                sn.focus();
                                sn.select();
                                break;
                            }
                        }
                    }
                }
            }

            // Barcode continuous navigation helper: stays strictly within the active model folder
            function moveToNextRowOrAddNew(currentRow) {
                let nextRow = currentRow.nextElementSibling;
                while (nextRow && nextRow.classList.contains('subtable-row') && nextRow.style.display === 'none') {
                    nextRow = nextRow.nextElementSibling;
                }

                if (nextRow && nextRow.classList.contains('subtable-row')) {
                    const nextSn = nextRow.querySelector('.row-sn');
                    if (nextSn) {
                        nextSn.focus();
                        nextSn.select();
                    }
                } else {
                    addBlankRows(1, true);
                }
            }

            // Attach listeners to row inputs
            function attachRowListeners(row) {
                const snInput = row.querySelector('.row-sn');
                const macInput = row.querySelector('.row-mac');
                const statusIndicator = row.querySelector('.row-status-indicator');
                const delBtn = row.querySelector('.btn-remove-row');

                let isChecking = false;

                function checkAndHandleDuplicate(autoAdvance = true) {
                    const sn = snInput?.value.trim();
                    if (!sn) {
                        row._lastCheckedSn = '';
                        row.classList.remove('row-duplicate');
                        row.classList.remove('is-confirmed-duplicate');
                        if (statusIndicator) statusIndicator.innerHTML = '';
                        updateRowNumbersAndCount();
                        return;
                    }

                    const chkSerialOnly = document.getElementById('chkScanModeSerialOnly');
                    const isSerialOnly = chkSerialOnly ? chkSerialOnly.checked : true;

                    // Immediately tag row with active encoder whenever serial is scanned or entered
                    const activeEncoderSelect = document.getElementById('activeEncoderSelect');
                    const curActiveEncId = activeEncoderSelect?.value || '{{ auth()->id() }}';
                    const curActiveEncName = activeEncoderSelect?.options[activeEncoderSelect.selectedIndex]?.getAttribute('data-name') || '{{ auth()->user()->name }}';
                    const rowEncInput = row.querySelector('.row-encoded-by');
                    const rowEncLabel = row.querySelector('.row-encoder-name');
                    if (rowEncInput) rowEncInput.value = curActiveEncId;
                    if (rowEncLabel) rowEncLabel.textContent = curActiveEncName;

                    if (row._lastCheckedSn === sn && !row.classList.contains('row-duplicate')) {
                        if (autoAdvance) {
                            if (!isSerialOnly && macInput) {
                                macInput.focus();
                                macInput.select();
                            } else {
                                moveToNextRowOrAddNew(row);
                            }
                        }
                        return;
                    }

                    // 1. Check in-page duplicate
                    let foundInPageRow = null;
                    let foundInPageNum = null;
                    container.querySelectorAll('.subtable-row').forEach(otherRow => {
                        if (otherRow === row) return;
                        const otherSn = otherRow.querySelector('.row-sn')?.value.trim();
                        if (otherSn && otherSn.toUpperCase() === sn.toUpperCase()) {
                            foundInPageRow = otherRow;
                            foundInPageNum = otherRow.querySelector('.subtable-row-num')?.textContent.trim() || 'ibang';
                        }
                    });

                    if (foundInPageRow) {
                        soundDuplicate();
                        row.classList.add('row-duplicate');
                        if (statusIndicator) {
                            statusIndicator.innerHTML = '<span class="badge badge-ber" style="font-size: 0.65rem; padding: 2px 5px;" title="Duplicate serial on this page">DUP</span>';
                        }
                        updateRowNumbersAndCount();

                        Swal.fire({
                            icon: 'warning',
                            title: '<span style="color: #DC2626; font-weight: 800;"><i class="bi bi-exclamation-triangle-fill"></i> DUPLICATE SCAN!</span>',
                            html: `
                                <div style="text-align: left; font-size: 0.9rem;">
                                    <p>Ang Serial Number na <strong>${escapeHtml(sn)}</strong> ay na-scan na sa <span style="background: #FEF2F2; color: #DC2626; font-weight: 800; padding: 2px 8px; border-radius: 4px;">Row #${foundInPageNum}</span> sa kasalukuyang transmittal!</p>
                                    <div style="background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 6px; padding: 10px; margin-top: 10px; font-size: 0.82rem; color: #92400E;">
                                        <i class="bi bi-info-circle-fill"></i> Pindutin ang <strong>Burahin</strong> upang mag-scan ng ibang serial, o <strong>Payagan pa rin</strong> kung ito ay sadyang duplicate.
                                    </div>
                                </div>
                            `,
                            showCancelButton: true,
                            confirmButtonText: '<i class="bi bi-trash"></i> Burahin ang Scan (Clear)',
                            confirmButtonColor: '#DC2626',
                            cancelButtonText: '<i class="bi bi-check2-circle"></i> Payagan pa rin (Allow Duplicate)',
                            cancelButtonColor: '#4B5563',
                            allowOutsideClick: false
                        }).then(res => {
                            if (res.isConfirmed) {
                                snInput.value = '';
                                row._lastCheckedSn = '';
                                row.classList.remove('row-duplicate');
                                row.classList.remove('is-confirmed-duplicate');
                                if (statusIndicator) statusIndicator.innerHTML = '';
                                snInput.focus();
                                snInput.select();
                                updateRowNumbersAndCount();
                            } else {
                                row._lastCheckedSn = sn;
                                row.classList.remove('row-duplicate');
                                row.classList.add('is-confirmed-duplicate');
                                if (statusIndicator) {
                                    statusIndicator.innerHTML = '<span class="badge" style="font-size: 0.65rem; background: #F59E0B; color: #FFF; padding: 2px 5px;" title="Duplicate unit allowed">DUP ALLOWED</span>';
                                }
                                updateRowNumbersAndCount();
                                if (autoAdvance) {
                                    if (!isSerialOnly && macInput) {
                                        macInput.focus();
                                        macInput.select();
                                    } else {
                                        moveToNextRowOrAddNew(row);
                                    }
                                }
                            }
                        });
                        return;
                    }

                    // 2. Check Database duplicate
                    const currentItemId = row.querySelector('.row-item-id')?.value || null;
                    if (isChecking) return;
                    isChecking = true;

                    fetch(checkDuplicateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            serial_number: sn,
                            exclude_id: currentItemId
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        isChecking = false;
                        if (data.exists && data.item) {
                            soundDuplicate();
                            row.classList.add('row-duplicate');
                            if (statusIndicator) {
                                statusIndicator.innerHTML = '<span class="badge badge-ber" style="font-size: 0.65rem; padding: 2px 5px;" title="Existing in database">EXISTING</span>';
                            }
                            updateRowNumbersAndCount();

                            let occurrencesHtml = '';
                            if (data.all_occurrences && data.all_occurrences.length > 0) {
                                occurrencesHtml = `
                                    <div style="max-height: 140px; overflow-y: auto; margin-top: 8px; border: 1px solid #E2E8F0; border-radius: 6px;">
                                        <table style="width: 100%; font-size: 0.78rem; text-align: left; border-collapse: collapse;">
                                            <thead style="background: #F1F5F9; color: #475569;">
                                                <tr>
                                                    <th style="padding: 4px 8px;">Transmittal</th>
                                                    <th style="padding: 4px 8px;">Batch</th>
                                                    <th style="padding: 4px 8px;">Status</th>
                                                    <th style="padding: 4px 8px;">Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${data.all_occurrences.map(o => `
                                                    <tr style="border-top: 1px solid #E2E8F0;">
                                                        <td style="padding: 4px 8px; font-weight: 700;">${escapeHtml(o.transmittal_no)}</td>
                                                        <td style="padding: 4px 8px;">${escapeHtml(o.batch_no)}</td>
                                                        <td style="padding: 4px 8px;">${escapeHtml(o.repair_status || o.stock_status)}</td>
                                                        <td style="padding: 4px 8px;">${escapeHtml(o.date || '-')}</td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                `;
                            }

                            Swal.fire({
                                icon: 'warning',
                                title: '<span style="color: #DC2626; font-weight: 800;"><i class="bi bi-exclamation-triangle-fill"></i> EXISTING RECORD DETECTED!</span>',
                                html: `
                                    <div style="text-align: left; font-size: 0.88rem;">
                                        <div style="background: #FEF2F2; border: 1px solid #F87171; border-radius: 6px; padding: 10px 12px; margin-bottom: 10px;">
                                            <div style="font-weight: 800; color: #991B1B; font-size: 0.95rem;">Serial Number: <span class="mono">${escapeHtml(sn)}</span></div>
                                            <div style="color: #7F1D1D; font-size: 0.82rem; margin-top: 4px;">
                                                Existing na sa system sa ilalim ng <strong>Transmittal: ${escapeHtml(data.item.transmittal_no)}</strong> (${escapeHtml(data.item.company_name || 'N/A')}).
                                            </div>
                                        </div>
                                        <div style="font-size: 0.8rem; color: #475569; margin-bottom: 4px;"><strong>Kasaysayan sa System (${data.count} record):</strong></div>
                                        ${occurrencesHtml}
                                        <div style="background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 6px; padding: 8px 10px; margin-top: 10px; font-size: 0.8rem; color: #1E40AF;">
                                            <i class="bi bi-info-circle-fill"></i> Kung ito ay <strong>Return Unit / Ikalawang Repair</strong>, pindutin ang <strong>"Payagan (Return Unit)"</strong> upang mai-save ito sa kasalukuyang transmittal.
                                        </div>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: '<i class="bi bi-trash"></i> Burahin ang Scan (Clear)',
                                confirmButtonColor: '#DC2626',
                                cancelButtonText: '<i class="bi bi-arrow-repeat"></i> Payagan (Return Unit)',
                                cancelButtonColor: '#2563EB',
                                allowOutsideClick: false
                            }).then(res => {
                                if (res.isConfirmed) {
                                    snInput.value = '';
                                    row._lastCheckedSn = '';
                                    row.classList.remove('row-duplicate');
                                    row.classList.remove('is-confirmed-duplicate');
                                    if (statusIndicator) statusIndicator.innerHTML = '';
                                    snInput.focus();
                                    snInput.select();
                                    updateRowNumbersAndCount();
                                } else {
                                    row._lastCheckedSn = sn;
                                    row.classList.remove('row-duplicate');
                                    row.classList.add('is-confirmed-duplicate');
                                    if (statusIndicator) {
                                        statusIndicator.innerHTML = '<span class="badge" style="font-size: 0.65rem; background: #2563EB; color: #FFF; padding: 2px 5px;" title="Return unit / Re-entry confirmed">RETURN UNIT</span>';
                                    }
                                    updateRowNumbersAndCount();
                                    if (autoAdvance) {
                                        if (!isSerialOnly && macInput) {
                                            macInput.focus();
                                            macInput.select();
                                        } else {
                                            moveToNextRowOrAddNew(row);
                                        }
                                    }
                                }
                            });
                        } else {
                            // Valid unique serial!
                            row._lastCheckedSn = sn;
                            soundSuccess();
                            row.classList.remove('row-duplicate');
                            if (statusIndicator) {
                                statusIndicator.innerHTML = '<i class="bi bi-check-lg" style="color: #10B981; font-weight: 800;"></i>';
                            }

                            updateRowNumbersAndCount();
                            if (autoAdvance) {
                                if (!isSerialOnly && macInput) {
                                    macInput.focus();
                                    macInput.select();
                                } else {
                                    moveToNextRowOrAddNew(row);
                                }
                            }
                        }
                    })
                    .catch(err => {
                        isChecking = false;
                        console.error('Duplicate check error:', err);
                        row._lastCheckedSn = sn;
                        updateRowNumbersAndCount();
                        if (autoAdvance) {
                            if (!isSerialOnly && macInput) {
                                macInput.focus();
                                macInput.select();
                            } else {
                                moveToNextRowOrAddNew(row);
                            }
                        }
                    });
                }

                let snDebounceTimer = null;
                if (snInput) {
                    snInput.addEventListener('input', function() {
                        row._lastCheckedSn = '';
                        clearTimeout(snDebounceTimer);
                        const val = this.value.trim();
                        if (!val) {
                            row.classList.remove('row-duplicate');
                            row.classList.remove('is-confirmed-duplicate');
                            if (statusIndicator) statusIndicator.innerHTML = '';
                            updateRowNumbersAndCount();
                        } else if (val.length >= 4) {
                            snDebounceTimer = setTimeout(() => {
                                checkAndHandleDuplicate(false);
                            }, 350);
                        }
                    });

                    snInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.keyCode === 13) {
                            e.preventDefault();
                            e.stopPropagation();
                            clearTimeout(snDebounceTimer);
                            checkAndHandleDuplicate(true);
                        }
                    });

                    snInput.addEventListener('change', function() {
                        clearTimeout(snDebounceTimer);
                        if (snInput.value.trim()) {
                            checkAndHandleDuplicate(false);
                        } else {
                            row._lastCheckedSn = '';
                            row.classList.remove('row-duplicate');
                            row.classList.remove('is-confirmed-duplicate');
                            if (statusIndicator) statusIndicator.innerHTML = '';
                            updateRowNumbersAndCount();
                        }
                    });
                }

                if (macInput) {
                    macInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.keyCode === 13) {
                            e.preventDefault();
                            e.stopPropagation();
                            soundSuccess();
                            updateRowNumbersAndCount();
                            moveToNextRowOrAddNew(row);
                        }
                    });

                    macInput.addEventListener('input', function() {
                        updateRowNumbersAndCount();
                    });
                }

                if (delBtn) {
                    delBtn.onclick = function(e) {
                        e.preventDefault();
                        e.stopPropagation();

                        const itemIdVal = row.querySelector('.row-item-id')?.value;
                        if (itemIdVal) {
                            deletedItemIds.add(parseInt(itemIdVal, 10));
                            const delInput = document.createElement('input');
                            delInput.type = 'hidden';
                            delInput.name = 'deleted_item_ids[]';
                            delInput.value = itemIdVal;
                            document.getElementById('editIncomingForm').appendChild(delInput);

                            // Realtime delete from database
                            fetch(`${deleteItemBaseUrl}/${itemIdVal}`, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json'
                                }
                            }).catch(err => console.warn(err));
                        }

                        const allRows = container.querySelectorAll('.subtable-row');
                        if (allRows.length === 1) {
                            // If it's the only row, just clear it instead of removing
                            if (snInput) snInput.value = '';
                            if (macInput) macInput.value = '';
                            const itemId = row.querySelector('.row-item-id');
                            if (itemId) itemId.value = '';
                            updateRowNumbersAndCount();
                            return;
                        }

                        row.remove();
                        updateRowNumbersAndCount();
                    };
                }
            }

            // Attach listeners to initially rendered rows
            container.querySelectorAll('.subtable-row').forEach(row => attachRowListeners(row));
            applyModelFilterToRows();
            updateRowNumbersAndCount();

            // Add Model Folder Button
            const btnAddModelFolder = document.getElementById('btnAddModelFolder');
            if (btnAddModelFolder) {
                btnAddModelFolder.addEventListener('click', promptAddNewModelFolder);
            }

            // Button to generate bulk rows
            if (btnGenerateCustomRows) {
                btnGenerateCustomRows.addEventListener('click', function() {
                    const count = parseInt(customRowQtyInput.value, 10) || 10;
                    if (count <= 0) return;
                    addBlankRows(count, true);
                });
            }

            if (btnLiveAddSingleRow) {
                btnLiveAddSingleRow.addEventListener('click', function() {
                    addBlankRows(1, true);
                });
            }

            // Bottom Add Row toolbar buttons
            document.querySelectorAll('.btn-add-row-bottom').forEach(btn => {
                btn.addEventListener('click', function() {
                    const qty = parseInt(this.getAttribute('data-qty'), 10) || 1;
                    addBlankRows(qty, true);
                });
            });

            // =========================================================
            // DEDICATED REALTIME BARCODE SCANNER DOCK LOGIC (OPTION A + B)
            // =========================================================

            const btnResequenceUnits = document.getElementById('btnResequenceUnits');
            const resequenceUrl = '{{ route('admin.incoming.resequence', $transmittal->id) }}';

            function updateActivePresetButton(currentNo) {
                const currentInt = parseInt(currentNo, 10) || 1;
                document.querySelectorAll('.btn-range-preset').forEach(btn => {
                    const r = parseInt(btn.getAttribute('data-range'), 10);
                    if (currentInt >= r && currentInt < r + 100) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                });
            }

            if (btnResequenceUnits) {
                btnResequenceUnits.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Auto-Arrange / Renumber 1..N',
                        html: `Nais mo bang ayusin ang numero ng lahat ng na-scan na units upang maging <strong>1 hanggang kabuuang bilang nang tuloy-tuloy</strong>?<br><br><small style="color: #64748B;">Aalisin nito ang anumang bakanteng puwang (gaps) sa pagitan ng mga preset ranges upang maging malinis bago i-print o i-export.</small>`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-sort-numeric-down"></i> Oo, I-arrange 1..N',
                        confirmButtonColor: '#2563EB',
                        cancelButtonText: 'Kanselahin',
                        cancelButtonColor: '#64748B'
                    }).then(res => {
                        if (res.isConfirmed) {
                            Swal.fire({
                                title: 'Inaayos ang Numbering...',
                                allowOutsideClick: false,
                                didOpen: () => Swal.showLoading()
                            });

                            fetch(resequenceUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json'
                                }
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data.success) {
                                    container.innerHTML = '';
                                    pollRealtimeUpdates();
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Naiayos na!',
                                        text: data.message,
                                        timer: 2500,
                                        showConfirmButton: false
                                    });
                                } else {
                                    Swal.fire('Error', data.message || 'Nabigong ayusin ang numbering.', 'error');
                                }
                            })
                            .catch(err => {
                                console.error('Resequence error:', err);
                                Swal.fire('Error', 'Nabigong kumonekta sa server.', 'error');
                            });
                        }
                    });
                });
            }

            document.querySelectorAll('.btn-range-preset').forEach(btn => {
                btn.addEventListener('click', function() {
                    const rangeVal = parseInt(this.getAttribute('data-range'), 10) || 1;
                    if (dockTargetItemNo) {
                        dockTargetItemNo.value = rangeVal;
                    }
                    document.querySelectorAll('.btn-range-preset').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    if (dockSerialInput) dockSerialInput.focus();
                });
            });

            if (dockTargetItemNo) {
                dockTargetItemNo.addEventListener('input', function() {
                    updateActivePresetButton(this.value);
                });
            }

            function executeDockScan() {
                if (isDockSaving) return;

                const sn = dockSerialInput?.value.trim() || '';
                const mac = dockMacInput?.value.trim() || '';
                const targetItemNo = parseInt(dockTargetItemNo?.value, 10) || 1;

                if (!sn) {
                    if (dockSerialInput) {
                        dockSerialInput.style.borderColor = '#EF4444';
                        setTimeout(() => {
                            if (dockSerialInput) dockSerialInput.style.borderColor = '#38BDF8';
                        }, 800);
                        dockSerialInput.focus();
                    }
                    return;
                }

                const currentModel = (activeModelFilter && activeModelFilter !== 'ALL')
                    ? activeModelFilter
                    : (headerModelInput?.value.trim() || '{{ $transmittal->model }}');
                const currentBrand = headerBrandInput?.value.trim() || '{{ $transmittal->brand }}';

                const activeEncoderSelect = document.getElementById('activeEncoderSelect');
                const activeEncId = activeEncoderSelect?.value || '{{ auth()->id() }}';

                isDockSaving = true;

                function doSendSave(allowDup = false) {
                    fetch(saveItemUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            target_item_no: targetItemNo,
                            serial_number: sn,
                            mac_address: mac || null,
                            model: currentModel,
                            brand: currentBrand,
                            encoded_by: activeEncId,
                            allow_duplicate: allowDup
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        isDockSaving = false;

                        if (data.is_duplicate && data.duplicate_info) {
                            soundDuplicate();
                            Swal.fire({
                                icon: 'warning',
                                title: '<span style="color: #DC2626; font-weight: 800;"><i class="bi bi-exclamation-triangle-fill"></i> DUPLICATE SERIAL DETECTED!</span>',
                                html: `
                                    <div style="text-align: left; font-size: 0.88rem;">
                                        <div style="background: #FEF2F2; border: 1px solid #F87171; border-radius: 6px; padding: 10px 12px; margin-bottom: 10px;">
                                            <div style="font-weight: 800; color: #991B1B; font-size: 0.95rem;">Serial: <span class="mono">${escapeHtml(sn)}</span></div>
                                            <div style="color: #7F1D1D; font-size: 0.82rem; margin-top: 4px;">
                                                Existing na sa system sa ilalim ng <strong>Transmittal: ${escapeHtml(data.duplicate_info.transmittal_no)}</strong> (${escapeHtml(data.duplicate_info.company_name || 'N/A')}).
                                            </div>
                                        </div>
                                        <div style="background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 6px; padding: 8px 10px; margin-top: 10px; font-size: 0.8rem; color: #1E40AF;">
                                            <i class="bi bi-info-circle-fill"></i> Nais mo ba itong i-save bilang <strong>Return Unit / Ikalawang Repair</strong>, o burahin ang scan?
                                        </div>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: '<i class="bi bi-arrow-repeat"></i> Payagan (Return Unit)',
                                confirmButtonColor: '#2563EB',
                                cancelButtonText: '<i class="bi bi-trash"></i> Burahin ang Scan (Clear)',
                                cancelButtonColor: '#DC2626',
                                allowOutsideClick: false
                            }).then(res => {
                                if (res.isConfirmed) {
                                    isDockSaving = true;
                                    doSendSave(true);
                                } else {
                                    if (dockSerialInput) {
                                        dockSerialInput.value = '';
                                        dockSerialInput.focus();
                                    }
                                }
                            });
                            return;
                        }

                        if (data.success && data.item) {
                            soundSuccess();

                            if (dockScanFlashIndicator) {
                                dockScanFlashIndicator.style.display = 'inline';
                                setTimeout(() => {
                                    if (dockScanFlashIndicator) dockScanFlashIndicator.style.display = 'none';
                                }, 1200);
                            }

                            personalSessionScans++;
                            if (dockSessionCountText) {
                                dockSessionCountText.textContent = `(${personalSessionScans} session)`;
                            }
                            if (dockPersonalCountText && data.my_scanned_count !== undefined) {
                                dockPersonalCountText.textContent = data.my_scanned_count;
                            }
                            if (dockTotalCountText && data.transmittal?.total_quantity !== undefined) {
                                dockTotalCountText.textContent = data.transmittal.total_quantity;
                            }
                            if (totalUnitsCount && data.transmittal?.total_quantity !== undefined) {
                                totalUnitsCount.textContent = data.transmittal.total_quantity;
                            }

                            if (dockTargetItemNo && data.next_target_item_no) {
                                dockTargetItemNo.value = data.next_target_item_no;
                                updateActivePresetButton(data.next_target_item_no);
                            }

                            if (dockSerialInput) dockSerialInput.value = '';
                            if (dockMacInput) dockMacInput.value = '';
                            if (btnDockClearSerial) btnDockClearSerial.style.display = 'none';

                            upsertRowFromItemData(data.item, true);
                            updateRowNumbersAndCount();

                            if (chkDockKeepFocus && chkDockKeepFocus.checked && dockSerialInput) {
                                dockSerialInput.focus();
                            }
                        } else {
                            soundError();
                            alert(data.message || 'Error saving item.');
                        }
                    })
                    .catch(err => {
                        isDockSaving = false;
                        console.error('Dock save error:', err);
                        soundError();
                    });
                }

                doSendSave(false);
            }

            if (dockSerialInput) {
                dockSerialInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.keyCode === 13) {
                        e.preventDefault();
                        const isSerialOnly = chkDockSerialOnly ? chkDockSerialOnly.checked : true;
                        if (!isSerialOnly && dockMacInput) {
                            dockMacInput.focus();
                            dockMacInput.select();
                        } else {
                            executeDockScan();
                        }
                    }
                });

                dockSerialInput.addEventListener('input', function() {
                    if (btnDockClearSerial) {
                        btnDockClearSerial.style.display = this.value ? 'block' : 'none';
                    }
                });
            }

            if (dockMacInput) {
                dockMacInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.keyCode === 13) {
                        e.preventDefault();
                        executeDockScan();
                    }
                });
            }

            if (btnDockClearSerial) {
                btnDockClearSerial.addEventListener('click', function() {
                    if (dockSerialInput) {
                        dockSerialInput.value = '';
                        btnDockClearSerial.style.display = 'none';
                        dockSerialInput.focus();
                    }
                });
            }

            if (btnDockInstantSave) {
                btnDockInstantSave.addEventListener('click', function() {
                    executeDockScan();
                });
            }

            // Realtime Polling across all tabs
            function pollRealtimeUpdates() {
                if (isDockSaving || isSubmitting) return;

                const activeEncoderSelect = document.getElementById('activeEncoderSelect');
                const activeEncId = activeEncoderSelect?.value || '{{ auth()->id() }}';

                fetch(`${getItemsUrl}?encoder_id=${encodeURIComponent(activeEncId)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) return;

                    if (dockSyncStatusBadge) {
                        dockSyncStatusBadge.style.color = '#38BDF8';
                        dockSyncStatusBadge.style.borderColor = 'rgba(255,255,255,0.2)';
                    }
                    if (dockSyncStatusText) {
                        dockSyncStatusText.textContent = 'REALTIME: LIVE';
                    }

                    if (data.transmittal?.total_quantity !== undefined) {
                        if (dockTotalCountText) dockTotalCountText.textContent = data.transmittal.total_quantity;
                        if (totalUnitsCount) totalUnitsCount.textContent = data.transmittal.total_quantity;
                    }

                    if (data.my_scanned_count !== undefined && dockPersonalCountText) {
                        dockPersonalCountText.textContent = data.my_scanned_count;
                    }

                    if (Array.isArray(data.items)) {
                        data.items.forEach(it => {
                            upsertRowFromItemData(it, false);
                        });
                        updateRowNumbersAndCount();
                    }
                })
                .catch(() => {
                    if (dockSyncStatusBadge) {
                        dockSyncStatusBadge.style.color = '#F59E0B';
                        dockSyncStatusBadge.style.borderColor = '#F59E0B';
                    }
                    if (dockSyncStatusText) {
                        dockSyncStatusText.textContent = 'RECONNECTING...';
                    }
                });
            }

            // Start polling every 1800ms
            const realtimePollingInterval = setInterval(pollRealtimeUpdates, 1800);

            // Re-poll immediately when active encoder changes
            const activeEncoderSelectEl = document.getElementById('activeEncoderSelect');
            if (activeEncoderSelectEl) {
                activeEncoderSelectEl.addEventListener('change', function() {
                    pollRealtimeUpdates();
                });
            }

            // Keep scanner input focused when auto-keep-focus is enabled
            document.addEventListener('click', function(e) {
                if (!chkDockKeepFocus || !chkDockKeepFocus.checked) return;
                const target = e.target;
                const isFormInput = target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable || target.closest('.swal2-container') || target.closest('.modal') || target.closest('.lookup-modal');
                if (!isFormInput && dockSerialInput) {
                    dockSerialInput.focus();
                }
            });

            // Initial UI sync
            updateDockActiveModelInfo();
            pollRealtimeUpdates();
            if (dockSerialInput) {
                setTimeout(() => dockSerialInput.focus(), 300);
            }

            // Quick Serial Lookup Tool
            window.openInspectorFor = function(serial) {
                if (!serial) return;
                modal.classList.add('active');
                inspectorLoading.style.display = 'block';
                inspectorContent.innerHTML = '';

                fetch(`${searchSerialUrl}?serial=${encodeURIComponent(serial)}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        inspectorLoading.style.display = 'none';
                        if (!data.found || !data.items || data.items.length === 0) {
                            inspectorContent.innerHTML = `
                            <div style="text-align: center; padding: 24px; color: var(--dftm-slate);">
                                <i class="bi bi-question-circle" style="font-size: 2.5rem; color: #94A3B8;"></i>
                                <div style="margin-top: 8px; font-weight: 700;">No existing records found for "${serial}".</div>
                            </div>
                        `;
                            return;
                        }

                        let html =
                            `<div style="margin-bottom: 12px; font-weight: 800; font-size: 0.95rem; color: var(--dftm-navy);">Found ${data.items.length} Occurrence(s) for "${serial}":</div>`;
                        data.items.forEach((it) => {
                            html += `
                            <div style="background: #F8FAFC; border: 1px solid var(--dftm-border); border-radius: 8px; padding: 14px; margin-bottom: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <span class="mono" style="font-weight: 800; color: #00205B; font-size: 1rem;">${it.serial_number}</span>
                                    <span class="badge ${it.repair_status === 'REPAIRED' ? 'badge-repaired' : (it.repair_status === 'BER' ? 'badge-ber' : 'badge-stock')}">
                                        ${it.repair_status || 'In process'}
                                    </span>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.82rem;">
                                    <div><strong>Transmittal:</strong> ${it.transmittal_no}</div>
                                    <div><strong>Batch:</strong> ${it.batch_no}</div>
                                    <div><strong>MAC:</strong> <span class="mono">${it.mac_address || '-'}</span></div>
                                    <div><strong>Model/Brand:</strong> ${it.brand || ''} ${it.model || ''}</div>
                                    <div><strong>Stock Status:</strong> <span class="badge badge-light">${it.stock_status}</span></div>
                                    <div><strong>Date Received:</strong> ${it.date || '-'}</div>
                                    <div><strong>Company:</strong> ${it.company || '-'}</div>
                                    <div><strong>Box No:</strong> ${it.box_no || '-'}</div>
                                </div>
                                ${it.technical_diagnostic ? `<div style="margin-top: 6px; font-size: 0.8rem;"><strong>Diagnostic:</strong> ${it.technical_diagnostic}</div>` : ''}
                                ${it.replace_parts ? `<div style="font-size: 0.8rem;"><strong>Replace Parts:</strong> ${it.replace_parts}</div>` : ''}
                            </div>
                        `;
                        });

                        inspectorContent.innerHTML = html;
                    })
                    .catch(() => {
                        inspectorLoading.style.display = 'none';
                        inspectorContent.innerHTML =
                            `<div style="color: #EF4444; padding: 16px;">Failed to load records.</div>`;
                    });
            };

            if (btnSearchSerialModal) {
                btnSearchSerialModal.addEventListener('click', function() {
                    const q = quickSerialSearchInput.value.trim();
                    if (!q) return alert('Please enter a Serial Number or MAC to search.');
                    openInspectorFor(q);
                });
            }

            if (quickSerialSearchInput) {
                quickSerialSearchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const q = this.value.trim();
                        if (q) openInspectorFor(q);
                    }
                });
            }

            function closeModal() {
                modal.classList.remove('active');
            }
            if (btnCloseInspectorModal) btnCloseInspectorModal.addEventListener('click', closeModal);
            if (btnCloseInspectorFooter) btnCloseInspectorFooter.addEventListener('click', closeModal);
        });
    </script>
@endsection
