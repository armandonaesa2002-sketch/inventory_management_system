<!DOCTYPE html>
<html>

<head>
    <title>Assignment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>

<body class="inventory-body">
    <div class="container">
        <section class="card">
            <header class="form-header">
                <div>
                    <h1 class="form-title">Assign Asset</h1>
                    <p class="form-subtitle">Link a device to a user and department.</p>
                </div>
                <a href="{{route('inventory.display_index')}}" class="btn btn-outline btn-sm">
                    Back to List
                </a>
            </header>

            <form action="{{route('inventory.assign_user')}}" method="POST">
                @csrf
                @method('put')

                

                <div class="form-group">
                    <label for="asset_id">Device Assignment</label>
                    <select name="asset_id" id="asset_id" class="select" required>
                        <option value="" selected>Select Device</option>
                        @foreach($data['assets'] as $asset)
                        @if($asset->device_type->code === 'desktop')
                        <option value="{{$asset->id}}">
                            {{$asset->asset_tag}} - {{$asset->brand}} - {{$asset->software->product_key_os}}
                        </option>
                        @else
                        <option value="{{$asset->id}}">
                            {{$asset->asset_tag}} - {{$asset->brand}} - {{$asset->model}} - {{$asset->serial_number}}
                        </option>
                        @endif
                        @endforeach
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="user_name" class="input" placeholder="User" required>
                    </div>

                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" class="select" required>
                            <option value="">Select Department</option>
                            @foreach($data['departments'] as $department)
                            <option value="{{$department->id}}">{{$department->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" class="input" placeholder="Location" required>
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <input type="text" name="designation" class="input" placeholder="Designation">
                    </div>

                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Inclusion</label>
                        <input type="text" name="inclusion" class="input" placeholder="Inclusion">
                    </div>
                    <div class="form-group">
                        <label>Prepared By</label>
                        <select name="prepared_by" id="" class="select" required>
                            <option value="">Select here</option>
                            @foreach($data['preparedby_options'] as $preparedby)
                            <option value="{{$preparedby->id}}">{{$preparedby->name}}</option>
                            @endforeach
                        </select>
                    </div>

                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone_number">Phone Number</label>
                        <input type="text" name="phone_number" id="phone_number" class="input">
                    </div>
                </div>

                <div class="step-actions">
                    <button type="submit" class="btn btn-primary">Assign User</button>
                    <a href="{{route('inventory.display_index')}}" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </section>
    </div>
</body>

</html>