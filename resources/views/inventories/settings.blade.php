<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href=" {{ asset('css/dashboard.css') }}">
    <title>Settings</title>
</head>

<body class="inventory-body">
    <div class="app-layout">
        <div class="mobile-sidebar-toggle">
            <button
                type="button"
                id="mobileSidebarToggle"
                aria-label="Open sidebar">
                ☰
            </button>
        </div>
        <aside class="sidebar" id="sidebar">

            <div class="sidebar-header">

                <div class="sidebar-logo">
                    INVENTORY
                </div>

                <button
                    type="button"
                    class="sidebar-toggle"
                    id="sidebarToggle"
                    aria-label="Toggle sidebar">
                    ☰
                </button>

            </div>

            <nav class="sidebar-nav">

                <a href="{{route('inventory.display_index')}}" class="sidebar-link">
                    <span class="sidebar-icon">⌂</span>
                    <span class="sidebar-text">Dashboard</span>
                </a>

                <a href="{{ route('inventory.ink_stock') }}" class="sidebar-link">
                    <span class="sidebar-icon">▣</span>
                    <span class="sidebar-text">Ink Stock</span>
                </a>

                <a href="{{route('inventory.settings')}}" class="sidebar-link active">
                    <span class="sidebar-icon">⚒</span>
                    <span class="sidebar-text">Settings</span>
                </a>

            </nav>
            <a href="{{ route('logout') }}"
                class="sidebar-link sidebar-logout"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <span class="sidebar-icon">⏻</span>
                <span class="sidebar-text">Logout</span>
            </a>

            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>

        </aside>
        <main class="main-content">
            <div class="container">
                <header class="top-bar">
                    <div>
                        <h1>Settings</h1>
                        <p class="text-muted">Manage preferences of inventory management</p>
                    </div>
                </header>
                @if($data['canViewDeviceTypes'])
                <section class="card" id="assets">
                    <div class="section-header">
                        <h2>Device Type Configuration</h2>
                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                            || auth()->user()->permissions()->where('name', 'manage_device_types')->exists())
                        <div class="section-header-actions">
                            <button type="button"
                                class="btn btn-primary"
                                onclick="openDatatypeModal()">
                                + Add Device Type
                            </button>
                        </div>
                        @endif
                    </div>


                    @if(session('success-devicetype'))
                    <div class="alert alert-success" id="datatypeMessage">
                        {{session('success-devicetype')}}
                    </div>
                    @endif
                    <div class="table-wrapper">
                        <table class="table">
                            <thead class="caps">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Asset Prefix</th>
                                    <th>Asset Identifier</th>
                                    <th>Status</th>
                                    <th>Basic Info</th>
                                    <th>Purchase</th>
                                    <th>Hardware</th>
                                    <th>License & Notes</th>
                                    <th colspan="2">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data['device_types'] as $device_type)
                                <tr>
                                    <td>{{$device_type->code}}</td>
                                    <td>{{$device_type->name}}</td>
                                    <td>{{$device_type->asset_prefix}}</td>
                                    <td>{{$device_type->identifier ? 'Produt Key' : 'Serial Number'}}</td>
                                    <td>
                                        <span class="status-badge {{$device_type->is_active ? 'status-inuse' : 'status-inactive'}}">
                                            {{$device_type->is_active ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge {{$device_type->has_basic ? 'status-inuse' : 'status-inactive'}}">
                                            {{$device_type->has_basic ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-badge {{$device_type->has_purchase ? 'status-inuse' : 'status-inactive'}}">
                                            {{$device_type->has_purchase ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge {{$device_type->has_hardware ? 'status-inuse' : 'status-inactive'}}">
                                            {{$device_type->has_hardware ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge {{$device_type->has_license_notes ? 'status-inuse' : 'status-inactive'}}">
                                            {{$device_type->has_license_notes ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>

                                    <td colspan="2">
                                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                        || auth()->user()->permissions()->where('name', 'manage_device_types')->exists())
                                        <button type="button"
                                            class="btn btn-sm btn-outline"
                                            onclick="openEditDatatypeModal(this)"
                                            data-id="{{ $device_type->id }}"
                                            data-code="{{ $device_type->code }}"
                                            data-name="{{ $device_type->name }}"
                                            data-prefix="{{ $device_type->asset_prefix }}"
                                            data-identifier="{{ $device_type->identifier }}"
                                            data-hardware="{{ $device_type->has_hardware ? '1' : '0' }}"
                                            data-purchase="{{ $device_type->has_purchase ? '1' : '0' }}"
                                            data-license="{{ $device_type->has_license_notes ? '1' : '0' }}">
                                            Edit
                                        </button>
                                        @endif


                                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                        || auth()->user()->permissions()->where('name', 'deactivate_device_types')->exists())
                                        <form action="{{ route('device_types.toggle', $device_type->id) }}"
                                            method="POST"
                                            style="display:inline;">
                                            @csrf
                                            @method('PATCH')

                                            @if ($device_type->is_active)
                                            <button type="submit"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Deactivate this device type?')">
                                                Deactivate
                                            </button>
                                            @else
                                            <button type="submit"
                                                class="btn btn-sm btn-primary"
                                                onclick="return confirm('Reactivate this device type?')">
                                                Reactivate
                                            </button>
                                            @endif
                                        </form>
                                        @endif

                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10">No record found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($errors->devicetype->any() && session('device_type_form_mode') === 'add_device_type')
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            openDatatypeModal();
                        });
                    </script>
                    @elseif (session('edit_device_type_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-id="{{ session('edit_device_type_id') }}"]`
                            );

                            if (button) {
                                openEditDatatypeModal(button);
                            }
                        });
                    </script>
                    @endif
                    <!-- {{-- ADD DATATYPE MODAL --}} -->
                    <div id="addDatatypeModal" class="modal">
                        <div class="modal-content">

                            <button type="button"
                                class="modal-close"
                                onclick="closeDatatypeModal()">
                                &times;
                            </button>

                            <h2 class="modal-title" id="datatypeModalTitle">Add Device Type</h2>
                            <p class="modal-text" id="datatypeModalText">Configure a new device type.</p>

                            <form action="{{route('device_type')}}" id="datatypeForm" method="POST">
                                @if ($errors->devicetype->any())
                                <div class="alert alert-danger" id="datatypeMessage">

                                    @foreach ($errors->devicetype->all() as $error)
                                    <p>{{ $error }}</p>
                                    @endforeach

                                </div>
                                @endif
                                @if (session('device_info'))
                                <div class="alert alert-success" id="datatypeMessage">
                                    {{ session('device_info') }}
                                </div>
                                @endif

                                @csrf
                                <input type="hidden" id="datatypeMethod" name="_method" value="POST">
                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="code">Code</label>
                                        <input type="text" id="code" class="input" name="code" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="name">Name</label>
                                        <input type="text" id="name" class="input" name="name" required>
                                    </div>
                                </div>

                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="asset_prefix">Asset Prefix</label>
                                        <input type="text" id="asset_prefix" name="asset_prefix" class="input" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="asset_identifier">Asset Identifier</label>
                                        <select name="asset_identifier" id="asset_identifier" class="input" required>
                                            <option value="">Liability Identifier</option>
                                            <option value="0">Serial Number</option>
                                            <option value="1">Product Key</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">

                                    <div class="form-group">
                                        <input type="hidden" name="has_basic" id="has_basic" value="1">
                                        <label class="radio-label">
                                            <input type="checkbox" checked disabled>
                                            Basic Info
                                        </label>
                                    </div>

                                    <div class="form-group">
                                        <label class="radio-label">
                                            <input type="checkbox" name="has_hardware" id="has_hardware" value="1">
                                            Hardware
                                        </label>
                                    </div>
                                </div>
                                <div class="form-row">

                                    <div class="form-group">
                                        <label class="radio-label">
                                            <input type="checkbox" name="has_purchase" id="has_purchase" value="1">
                                            Purchase
                                        </label>
                                    </div>
                                    <div class="form-group">
                                        <label class="radio-label">
                                            <input type="checkbox" name="has_license_notes" id="has_license_notes" value="1">
                                            License & Notes
                                        </label>
                                    </div>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 18px;">
                                    <button type="submit" id="datatypeSubmit" class="btn btn-primary">
                                        Save Datatype
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="closeDatatypeModal()">Cancel</button>
                                </div>

                            </form>
                        </div>
                    </div>

                </section>
                @endif
                <!-- DEPARTMENT -->
                 @if($data['canViewDepartments'])
                <section class="card" id="department">
                    <div class="section-header">
                        <h2>Department Configuration</h2>
                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                            || auth()->user()->permissions()->where('name', 'manage_departments')->exists())
                        <div class="section-header-actions">
                            <button type="button"
                                class="btn btn-primary"
                                onclick="openDepartmentModal()">
                                + Add Department
                            </button>
                        </div>
                        @endif
                    </div>


                    @if(session('success-department'))
                    <div class="alert alert-success" id="datatypeMessage">
                        {{session('success-department')}}
                    </div>
                    @endif
                    <div class="table-wrapper">
                        <table class="table">
                            <thead class="caps">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data['departments'] as $department)
                                <tr>
                                    <td>{{$department->code}}</td>
                                    <td>{{$department->name}}</td>
                                    <td>
                                        <span class="status-badge {{$department->is_active ? 'status-inuse' : 'status-inactive'}}">
                                            {{$department->is_active ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>
                                    <td colspan="2">
                                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                        || auth()->user()->permissions()->where('name', 'manage_departments')->exists())
                                        
                                        <button type="button"
                                            class="btn btn-sm btn-outline"
                                            onclick="openEditDepartmentModal(this)"
                                            data-deptid="{{ $department->id }}"
                                            data-deptcode="{{ $department->code }}"
                                            data-deptname="{{ $department->name }}">
                                            Edit
                                        </button>
                                        @endif


                                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                        || auth()->user()->permissions()->where('name', 'deactivate_departments')->exists())
                                        <form action="{{route('department.toggle', $department->id)}}"
                                            method="POST"
                                            style="display:inline;">
                                            @csrf
                                            @method('PATCH')

                                            @if ($department->is_active)
                                            <button type="submit"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Deactivate this department?')">
                                                Deactivate
                                            </button>
                                            @else
                                            <button type="submit"
                                                class="btn btn-sm btn-primary"
                                                onclick="return confirm('Reactivate this department?')">
                                                Reactivate
                                            </button>
                                            @endif
                                        </form>
                                        @endif

                                    </td>

                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4">No record found</td>
                                </tr>

                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($errors->department->any() && session('edit_department_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-deptid="{{ session('edit_department_id') }}"]`
                            );

                            if (button) {
                                openEditDepartmentModal(button);
                            }
                        });
                    </script>

                    @elseif (session('info') && session('edit_department_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-deptid="{{ session('edit_department_id') }}"]`
                            );

                            if (button) {
                                openEditDepartmentModal(button);
                            }
                        });
                    </script>
                    @endif
                    <!-- {{-- ADD DEPARTMENT MODAL --}} -->
                    <div id="addDepartmentModal" class="modal">
                        <div class="modal-content">

                            <button type="button"
                                class="modal-close"
                                onclick="closeDepartmentModal()">
                                &times;
                            </button>

                            <h2 class="modal-title" id="departmentModalTitle">Add Department</h2>
                            <p class="modal-text" id="departmentModalText">Configure a new department.</p>

                            <form action="{{route('department')}}" id="departmentForm" method="POST">
                                @if ($errors->department->any())
                                <div class="alert alert-danger" id="departmentMessage">

                                    @foreach ($errors->department->all() as $error)
                                    <p>{{ $error }}</p>
                                    @endforeach

                                </div>
                                @endif
                                @if (session('info'))
                                <div class="alert alert-success" id="departmentMessage">
                                    {{ session('info') }}
                                </div>
                                @endif

                                @if ($errors->department->any() && session('department_form_mode') === 'add')
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        document.getElementById('addDepartmentModal').style.display = 'block';
                                    });
                                </script>
                                @endif

                                @csrf
                                <input type="hidden" id="departmentMethod" name="_method" value="POST">
                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="dept_code">Code</label>
                                        <input type="text" id="dept_code" class="input" name="dept_code"
                                            required>
                                    </div>
                                    <div class="form-group">
                                        <label for="dept_name">Name</label>
                                        <input type="text" id="dept_name" class="input" name="dept_name"
                                            required>
                                    </div>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 18px;">
                                    <button type="submit" id="departmentSubmit" class="btn btn-primary">
                                        Save Department
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="closeDepartmentModal()">Cancel</button>
                                </div>

                            </form>
                        </div>
                    </div>



                </section>
                @endif


                <!-- PREPARED BY -->
                 @if($data['canViewPreparedBy'])
                <section class="card" id="preparedby">
                    <div class="section-header">
                        <h2>Prepared By Configuration</h2>
                        @if(
                            ($data['user']->is_protected && $data['user']->role === 'admin')
                            || $data['user']->permissions()->where('name', 'manage_prepared_by')->exists()
                        )
                        <div class="section-header-actions">
                            <button type="button"
                                class="btn btn-primary"
                                onclick="openPreparedbyModal()">
                                + Add Name
                            </button>
                        </div>
                        @endif
                    </div>


                    @if(session('success-preparedby'))
                    <div class="alert alert-success" id="datatypeMessage">
                        {{session('success-preparedby')}}
                    </div>
                    @endif
                    <div class="table-wrapper">
                        <table class="table">
                            <thead class="caps">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data['preparedby_options'] as $preparedby)
                                <tr>
                                    <td>{{$preparedby->code}}</td>
                                    <td>{{$preparedby->name}}</td>
                                    <td>
                                        <span class="status-badge {{$preparedby->is_active ? 'status-inuse' : 'status-inactive'}}">
                                            {{$preparedby->is_active ? 'Active' : 'Inactive'}}
                                        </span>
                                    </td>
                                    <td colspan="2">
                                        @if(
                                            ($data['user']->is_protected && $data['user']->role === 'admin')
                                            || $data['user']->permissions()->where('name', 'manage_prepared_by')->exists()
                                        )
                                        <button type="button"
                                            class="btn btn-sm btn-outline"
                                            onclick="openEditPreparedbyModal(this)"
                                            data-prepid="{{ $preparedby->id }}"
                                            data-prepcode="{{ $preparedby->code }}"
                                            data-prepname="{{ $preparedby->name }}">
                                            Edit
                                        </button>
                                        @endif


                                        @if(
                                            ($data['user']->is_protected && $data['user']->role === 'admin')
                                            || $data['user']->permissions()->where('name', 'deactivate_prepared_by')->exists()
                                        )
                                        <form action="{{route('preparedby.toggle', $preparedby->id)}}"
                                            method="POST"
                                            style="display:inline;">
                                            @csrf
                                            @method('PATCH')

                                            @if ($preparedby->is_active)
                                            <button type="submit"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Deactivate this name?')">
                                                Deactivate
                                            </button>
                                            @else
                                            <button type="submit"
                                                class="btn btn-sm btn-primary"
                                                onclick="return confirm('Reactivate this name?')">
                                                Reactivate
                                            </button>
                                            @endif
                                        </form>
                                        @endif

                                    </td>

                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4">No record found</td>
                                </tr>

                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($errors->preparedby->any() && session('edit_preparedby_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-prepid="{{ session('edit_preparedby_id') }}"]`
                            );

                            if (button) {
                                openEditPreparedbyModal(button);
                            }
                        });
                    </script>

                    @elseif (session('info-preparedby') && session('edit_preparedby_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-prepid="{{ session('edit_preparedby_id') }}"]`
                            );

                            if (button) {
                                openEditPreparedbyModal(button);
                            }
                        });
                    </script>
                    @endif
                    <!-- {{-- ADD PREPARED BY MODAL --}} -->
                    <div id="addPreparedbyModal" class="modal">
                        <div class="modal-content">

                            <button type="button"
                                class="modal-close"
                                onclick="closePreparedbyModal()">
                                &times;
                            </button>

                            <h2 class="modal-title" id="preparedbyModalTitle">Add Prepared by</h2>
                            <p class="modal-text" id="preparedbyModalText">Configure a new name.</p>

                            <form action="{{route('preparedby')}}" id="preparedbyForm" method="POST">
                                @if ($errors->preparedby->any())
                                <div class="alert alert-danger" id="preparedbyMessage">

                                    @foreach ($errors->preparedby->all() as $error)
                                    <p>{{ $error }}</p>
                                    @endforeach

                                </div>
                                @endif
                                @if (session('info-preparedby'))
                                <div class="alert alert-success" id="preparedbyMessage">
                                    {{ session('info-preparedby') }}
                                </div>
                                @endif

                                @if ($errors->preparedby->any() && session('preparedby_form_mode') === 'add_preparedby')
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        document.getElementById('addPreparedbyModal').style.display = 'block';
                                    });
                                </script>
                                @endif

                                @csrf
                                <input type="hidden" id="preparedbyMethod" name="_method" value="POST">
                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="prep_code">Code</label>
                                        <input type="text" id="prep_code" class="input" name="prep_code"
                                            required>
                                    </div>
                                    <div class="form-group">
                                        <label for="prep_name">Name</label>
                                        <input type="text" id="prep_name" class="input" name="prep_name"
                                            required>
                                    </div>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 18px;">
                                    <button type="submit" id="preparedbySubmit" class="btn btn-primary">
                                        Save Name
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="closePreparedbyModal()">Cancel</button>
                                </div>

                            </form>
                        </div>
                    </div>



                </section>
                @endif


                <!-- IMPORT HISTORY -->
                 @if($data['canViewImportBatches'])
                <section class="card" id="import_alert">
                    <div class="section-header">
                        <h2>Import Batch History</h2>
                    </div>


                    @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif
                    <div class="table-wrapper">
                        <table class="table">
                            <thead class="caps">
                                <tr>
                                    <th>Batch Code</th>
                                    <th>File Name</th>
                                    <th>Imported By</th>
                                    <th>Total Success</th>
                                    <th>Total Failed</th>
                                    <th>Imported At</th>
                                    <th>Reverted At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data['asset_import_batch'] as $asset_import_batch)
                                <tr>
                                    <td>{{$asset_import_batch->batch_code}}</td>
                                    <td>{{$asset_import_batch->file_name}}</td>
                                    <td>{{$asset_import_batch->users->name}}</td>
                                    <td>{{$asset_import_batch->total_success}}</td>
                                    <td>{{$asset_import_batch->total_failed}}</td>
                                    <td>{{$asset_import_batch->imported_at}}</td>
                                    <td>{{$asset_import_batch->reverted_at ?? '-'}}</td>

                                    @if(!$asset_import_batch->reverted_at)
                                    <td>
                                        @if(
                                                ($data['user']->is_protected && $data['user']->role === 'admin')
                                                || $data['user']->permissions()->where('name', 'revert_import_batches')->exists()
                                            )

                                        <form action="{{ route('assets.import.revert', $asset_import_batch->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to revert this import? All assets and related records from this batch will be deleted.')">

                                            @csrf
                                            <input type="hidden" name="return_to" value="settings">

                                            <button type="submit" class="btn btn-danger">
                                                Revert
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                    @else
                                    <td class="text-muted">
                                        <p>Reverted</p>
                                    </td>
                                    @endif

                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4">No record found</td>
                                </tr>

                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination-wrapper">
                        {{ $data['asset_import_batch']->links() }}
                    </div>

                </section>
                @endif
                <!-- User management -->
                 @if($data['canViewUsers'])
                <section class="card" id="user_alert">
                    <div class="section-header">
                        <h2>User Management</h2>
                        @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                            || auth()->user()->permissions()->where('name', 'create_users')->exists())
                        <div class="section-header-actions">
                            <button type="button"
                                class="btn btn-primary"
                                onclick="openUserModal()">
                                + Add User
                            </button>
                        </div>
                        @endif
                    </div>


                    @if(session('user-success'))
                    <div class="alert alert-success">
                        {{ session('user-success') }}
                    </div>
                    @endif

                    @if(session('user-error'))
                    <div class="alert alert-danger">
                        {{ session('user-error') }}
                    </div>
                    @endif
                    <div class="table-wrapper">
                        <table class="table">
                            <thead class="caps">
                                <tr>
                                    <th>#</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Account Type</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data['users'] as $user)
                                    <tr>
                                        <td>{{ $user->id }}</td>
                                        <td>{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ ucfirst($user->role) }}</td>
                                        <td>
                                            <span class="status-badge {{$user->status ? 'status-inuse' : 'status-inactive'}}">
                                                {{ $user->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($user->is_protected)
                                                <span class="badge bg-success">
                                                    Main Admin
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    Regular Account
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!$user->is_protected)
                                                @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                                    || auth()->user()->permissions()->where('name', 'edit_users')->exists())
                                                <button type="button"
                                                    class="btn btn-sm btn-outline"
                                                    onclick="openEditUserModal(this)"
                                                    data-userid="{{ $user->id }}"
                                                    data-username="{{ $user->name }}"
                                                    data-useremail="{{ $user->email }}"
                                                    data-role="{{ $user->role }}"
                                                    data-permissions='@json($user->permissions->pluck("name"))'>
                                                    Edit
                                                </button>
                                                @endif

                                                @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                                    || auth()->user()->permissions()->where('name', 'change_user_status')->exists())
                                                <form action="{{route('user.toggle', $user->id)}}"
                                                    method="POST"
                                                    style="display:inline;">
                                                    @csrf
                                                    @method('PATCH')

                                                    @if ($user->status)
                                                    <button type="submit"
                                                        class="btn btn-sm deactivate"
                                                        onclick="return confirm('Deactivate this account?')">
                                                        Deactivate
                                                    </button>
                                                    @else
                                                    <button type="submit"
                                                        class="btn btn-sm btn-primary"
                                                        onclick="return confirm('Reactivate this account?')">
                                                        Reactivate
                                                    </button>
                                                    @endif
                                                </form>
                                                @endif
                                                @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                                    || auth()->user()->permissions()->where('name', 'delete_users')->exists())
                                                <form action="{{route('user.delete', $user->id)}}"
                                                    method="POST"
                                                    style="display:inline;">
                                                    @csrf
                                                    @method('delete')
                                                    <button type="submit"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Permanently delete this account? This action cannot be undone.')">
                                                        Delete
                                                    </button>
                                                </form>
                                                @endif

                                            @else
                                                <span class="text-muted">
                                                    Protected
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            No users found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    

                    @if ($errors->user->any() && session('edit_user_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-userid="{{ session('edit_user_id') }}"]`
                            );

                            if (button) {
                                openEditUserModal(button);
                            }
                        });
                    </script>

                    @elseif (session('info-user') && session('edit_user_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const button = document.querySelector(
                                `[data-userid="{{ session('edit_user_id') }}"]`
                            );

                            if (button) {
                                openEditUserModal(button);
                            }
                        });
                    </script>
                    @endif
                    <!-- {{-- ADD USER ACCOUNT MODAL --}} -->
                    <div id="addUserModal" class="modal">
                        <div class="modal-content">

                            <button type="button"
                                class="modal-close"
                                onclick="closeUserModal()">
                                &times;
                            </button>

                            <h2 class="modal-title" id="userModalTitle">Add New Account</h2>
                            <p class="modal-text" id="userModalText">Configure a new account.</p>

                            <form action="{{route('create_account')}}" id="userForm" method="POST">
                                @if ($errors->user->any())
                                <div class="alert alert-danger" id="userMessage">

                                    @foreach ($errors->user->all() as $error)
                                    <p>{{ $error }}</p>
                                    @endforeach

                                </div>
                                @endif
                                @if (session('info-user'))
                                <div class="alert alert-success" id="userMessage">
                                    {{ session('info-user') }}
                                </div>
                                @endif

                                @if ($errors->user->any() && session('user_form_mode') === 'add_user')
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        document.getElementById('addUserModal').style.display = 'block';
                                    });
                                </script>
                                @endif

                                @csrf
                                <input type="hidden" id="userMethod" name="_method" value="POST">
                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="username">User Name</label>
                                        <input type="text" id="username" class="input" name="username"
                                            required>
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email</label>
                                        <input type="email" id="email" class="input" name="email"
                                            required>
                                    </div>
                                </div>
                                <div class="form-row">

                                    <div class="form-group">
                                        <label for="password">Password</label>
                                        
                                            <input type="password" id="password" class="input" name="password" required>
                                            <button type="button" class="toggle-password1"
                                                onclick="togglePassword('password', this)"
                                                aria-label="Show password">
                                                show
                                            </button>
                                        
                                    </div>
                                    <div class="form-group">
                                        <label for="role">Role</label>
                                        <select name="role" id="role" class="input" required>
                                            <option value="" selected>Select Role</option>
                                            <option value="admin">Admin</option>
                                            <option value="staff">Staff</option>
                                            <option value="guest">Guest</option>
                                        </select>
                                        
                                    </div>
                                </div>
                                <!-- USER PERMISSIONS -->
                                <div id="userPermissionsSection" style="display: none;">

                                    <h4>Account Permissions</h4>
                                    <p class="text-muted">
                                        Customize the access permissions of this user.
                                    </p>

                                    <div id="permissionContainer">

                                        <!-- DASHBOARD - ASSETS -->
                                        <h4>Dashboard - Assets</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_assets">
                                                    View Assets
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="create_asset">
                                                    Single Add
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="create_multiple_assets">
                                                    Multiple Add
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="edit_asset">
                                                    Edit Asset
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="delete_asset">
                                                    Delete Asset
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="import_assets">
                                                    Import Assets
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="export_assets">
                                                    Export Assets
                                                </label>
                                            </div>
                                        </div>
                                        <h4>Assignment & Repair History</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_assignments">
                                                    View Assignments
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="assign_assets">
                                                    Assign Assets
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="edit_assignments">
                                                    Edit
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="delete_assignments">
                                                    Delete Assignments
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="return_assets">
                                                    Return Assets
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="undo_assignments">
                                                    Undo Assignments
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="complete_repairs">
                                                    Complete Repairs
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="download_liability">
                                                    Download Liability
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_repair_history">
                                                    Repair History
                                                </label>
                                            </div>
                                        </div>
                                        <h4>Ink Stock</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_ink_stock">
                                                    View Ink Stock
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_ink_stock">
                                                    Manage Ink Stock
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="export_ink">
                                                    Export Ink
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_ink_transactions">
                                                    View Ink Transactions
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_ink_transactions">
                                                    Manage Ink Transactions
                                                </label>
                                            </div>
                                        </div>
                                        <h4>Settings Configuration</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_device_types">
                                                    View Device Types
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_device_types">
                                                    Manage Device Types
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="deactivate_device_types">
                                                    Deactivate Device Types
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_departments">
                                                    View Departments
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_departments">
                                                    Manage Departments
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="deactivate_departments">
                                                    Deactivate Departments
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_prepared_by">
                                                    View Prepared By
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_prepared_by">
                                                    Manage Prepared By
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="deactivate_prepared_by">
                                                    Deactivate Prepared By
                                                </label>
                                            </div>
                                        </div>
                                        <h4>Import Batch History</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_import_batches">
                                                    View Import Batches
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="revert_import_batches">
                                                    Revert Import Batches
                                                </label>
                                            </div>
                                            
                                        </div>
                                        <h4>Account Settings</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="edit_own_profile">
                                                    Edit Own Profile
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="change_own_password">
                                                    Change Own Password
                                                </label>
                                            </div>
                                            
                                        </div>
                                        <h4>User Management</h4>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="view_users">
                                                    View Users
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="create_users">
                                                    Create Users
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="edit_users">
                                                    Edit Users
                                                </label>
                                            </div>
                                            
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="delete_users">
                                                    Delete Users
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="change_user_status">
                                                    Change User Status
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="assign_user_roles">
                                                    Assign User Roles
                                                </label>
                                            </div>
                                            
                                        </div>
                                        <div class="form-row2">
                                            <div class="form-group">
                                                <label class="radio-label">
                                                    <input type="checkbox" name="permissions[]" value="manage_user_permissions">
                                                    Manage User Permissions
                                                </label>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 18px;">
                                    <button type="submit" id="userSubmit" class="btn btn-primary">
                                        Save Account
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="closeUserModal()">Cancel</button>
                                </div>

                            </form>
                        </div>
                    </div>



                </section>
                @endif

                <section class="card settings-card">
                    <div class="section-header" id="account">
                        <div>
                            <h2>Account Settings</h2>
                            <p class="text-muted">Update your information account.</p>
                        </div>


                    </div>
                    @if(session('no_change'))
                    <div class="alert alert-success">
                        {{session('no_change')}}
                    </div>
                    @endif
                    @if(session('success-update'))
                    <div class="alert alert-success">
                        {{session('success-update')}}
                    </div>
                    @endif
                    @if(session('success-password'))
                    <div class="alert alert-success">
                        {{session('success-password')}}
                    </div>
                    @endif
                    @if($errors->getBag('update-error')->any())
                        <div class="alert alert-danger">
                            @foreach($errors->getBag('update-error')->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{route('update_info', $data['user']->id)}}#account" method="POST">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Name</label>
                                <input class="input" type="text" id="name" name="name" value="{{$data['user']->name}}" required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input class="input" type="email" id="email" name="email" value="{{$data['user']->email}}" required>
                            </div>
                        </div>
                        <div class="section-header-actions">
                        </div>
                        <div class="settings-actions">
                            @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                || auth()->user()->permissions()->where('name', 'change_own_password')->exists())
                            <button type="button"
                                class="btn btn-primary"
                                onclick="openChangePasswordModal()">
                                Change Password
                            </button>
                            @endif
                            @if(auth()->user()->is_protected && auth()->user()->role === 'admin'
                                || auth()->user()->permissions()->where('name', 'edit_own_profile')->exists())
                            <button class="btn btn-primary" type="submit">Save Changes</button>
                            @endif
                        </div>
                    </form>
                </section>
                @if($errors->password->any())
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        openChangePasswordModal();
                    });
                </script>
                @endif
                <!-- {{-- CHANGE PASSWORD MODAL --}} -->
                <div id="changePasswordModal" class="modal">
                    <div class="modal-content">

                        <button type="button"
                            class="modal-close"
                            onclick="closeChangePasswordModal()">
                            &times;
                        </button>

                        <h2 class="modal-title">Change Password</h2>
                        <p class="modal-text">Change your password</p>

                        <form action="{{route('change_password')}}#account" id="changePasswordForm" method="POST">
                            @csrf
                            @if ($errors->password->any())
                            <div class="alert alert-danger" id="changePasswordMessage">
                                <ul>
                                    @foreach ($errors->password->all() as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif

                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" class="input" name="current_password"
                                    required>
                            </div>


                            <div class="form-group">
                                <div class="password-wrapper">

                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" class="input" name="new_password"
                                        required>
                                    <button type="button" class="toggle-password"
                                        onclick="togglePassword('new_password', this)"
                                        aria-label="Show password">
                                        show
                                    </button>
                                </div>
                            </div>


                            <div class="form-group">
                                <div class="password-wrapper">

                                    <label for="confirm_password">Confirm Password</label>
                                    <input type="password" id="confirm_password" class="input" name="confirm_password"
                                        required>
                                    <button type="button" class="toggle-password"
                                        onclick="togglePassword('confirm_password', this)"
                                        aria-label="Show password">
                                        show
                                    </button>
                                </div>
                            </div>


                            <div style="display: flex; gap: 10px; margin-top: 18px;">
                                <button type="submit" id="changePasswordSubmit" class="btn btn-primary">
                                    Change password
                                </button>
                                <button type="button" class="btn btn-outline" onclick="closeChangePasswordModal()">Cancel</button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </main>

    </div>

    <script src="{{ asset('js/modal.js') }}"></script>
    <script src="{{ asset('js/sidebar.js') }}"></script>
    <script>
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);

            if (input.type === "password") {
                input.type = "text";
                button.textContent = "hide";
                button.setAttribute("aria-label", "Hide password");
            } else {
                input.type = "password";
                button.textContent = "show";
                button.setAttribute("aria-label", "Show password");
            }
        }
    </script>

</body>

</html>