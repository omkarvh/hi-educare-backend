<form action="{{ route('superadmin.settings.fcm.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <h5 class="section-header header-danger d-flex justify-content-between align-items-center">
        <span><i class="fas fa-bell"></i> Firebase Cloud Messaging (Push Notifications)</span>
        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#fcmGuideModal">
            <i class="fas fa-book-open mr-1"></i> Full Setup Guide
        </button>
    </h5>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Enable FCM Platform-Wide</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="fcm_platform_enabled" name="fcm_platform_enabled" value="1" {{ ($settings['fcm_platform_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="fcm_platform_enabled">Active</label>
                </div>
                <small class="text-muted">Master switch. When disabled, no school can send push notifications.</small>
            </div>
        </div>
        <div class="col-md-8">
            <div class="callout callout-info py-2">
                <small><i class="fas fa-info-circle"></i> Upload your Firebase <strong>Service Account JSON</strong> file from the Firebase Console → Project Settings → Service Accounts → Generate new private key.</small>
            </div>
        </div>
    </div>

    <hr>
    <h6 class="text-bold"><i class="fas fa-key"></i> Server Configuration (Service Account)</h6>
    <div class="row">
        <div class="col-md-8">
            <div class="form-group">
                <label>Service Account JSON File</label>
                <div class="input-group">
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="fcm_service_account_file" name="fcm_service_account_file" accept=".json">
                        <label class="custom-file-label" for="fcm_service_account_file">Choose file...</label>
                    </div>
                </div>
                <small class="text-muted">Upload the JSON file downloaded from Firebase Console.</small>
            </div>
        </div>
        <div class="col-md-4 d-flex align-items-center">
            @php
                $hasServerConfig = !empty($settings['fcm_server_config'] ?? '');
                $serverConfigData = $hasServerConfig ? json_decode($settings['fcm_server_config'], true) : null;
            @endphp
            @if($hasServerConfig && $serverConfigData)
                <div class="text-success">
                    <i class="fas fa-check-circle fa-2x"></i><br>
                    <small class="text-bold">Configured</small><br>
                    <small class="text-muted">Project: {{ $serverConfigData['project_id'] ?? 'N/A' }}</small>
                </div>
            @else
                <div class="text-muted">
                    <i class="fas fa-times-circle fa-2x text-danger"></i><br>
                    <small class="text-bold">Not Configured</small>
                </div>
            @endif
        </div>
    </div>

    <hr>
    <h6 class="text-bold"><i class="fas fa-mobile-alt"></i> Client App Configuration</h6>
    <p class="text-muted text-sm mb-3">Find these in Firebase Console → Project Settings → General → Your apps → Config.</p>
    @php $fcmAppConfig = json_decode($settings['fcm_app_config'] ?? '{}', true) ?? []; @endphp
    <div class="row">
        <div class="col-md-6">
            <div class="form-group"><label>API Key <span class="text-danger">*</span></label><input type="text" name="fcm_app_config[apiKey]" class="form-control" placeholder="AIzaSy..." value="{{ $fcmAppConfig['apiKey'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>App ID <span class="text-danger">*</span></label><input type="text" name="fcm_app_config[appId]" class="form-control" placeholder="1:xxxx:android:xxxx" value="{{ $fcmAppConfig['appId'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Project ID <span class="text-danger">*</span></label><input type="text" name="fcm_app_config[projectId]" class="form-control" placeholder="my-school-erp" value="{{ $fcmAppConfig['projectId'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Messaging Sender ID <span class="text-danger">*</span></label><input type="text" name="fcm_app_config[messagingSenderId]" class="form-control" placeholder="123456789" value="{{ $fcmAppConfig['messagingSenderId'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Storage Bucket (Optional)</label><input type="text" name="fcm_app_config[storageBucket]" class="form-control" placeholder="my-school-erp.appspot.com" value="{{ $fcmAppConfig['storageBucket'] ?? '' }}"></div>
        </div>
    </div>

    <hr>
    <h6 class="text-bold"><i class="fas fa-user-tie"></i> Staff App (Optional)</h6>
    <p class="text-muted text-sm mb-3">
        The config above belongs to the <strong>Parent/Student app</strong> package. For correct per-app identity, register the
        <strong>Staff app</strong> package as a second Android app in the <em>same</em> Firebase project
        (Project Settings → Your apps → Add app) and paste its App ID here. Leave blank to reuse the parent app's config —
        push still works, but Google may enforce package checks in future and per-app stats stay merged.
        Project ID and Sender ID are shared automatically.
    </p>
    @php $fcmStaffConfig = json_decode($settings['fcm_app_config_staff'] ?? '{}', true) ?? []; @endphp
    <div class="row">
        <div class="col-md-6">
            <div class="form-group"><label>Staff App ID</label><input type="text" name="fcm_app_config_staff[appId]" class="form-control" placeholder="1:xxxx:android:yyyy (staff package)" value="{{ $fcmStaffConfig['appId'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Staff API Key (only if different)</label><input type="text" name="fcm_app_config_staff[apiKey]" class="form-control" placeholder="Inherits main API Key when blank" value="{{ $fcmStaffConfig['apiKey'] ?? '' }}"></div>
        </div>
    </div>

    <hr>

    <h6 class="text-bold"><i class="fas fa-bus"></i> Driver App (Optional)</h6>
    <p class="text-muted text-sm mb-3">
        Same idea for the <strong>Driver app</strong> package. This one is not cosmetic: the bus-trip
        reminder ladder pushes to the driver's phone at T-30, T-10 and when a run is overdue, and a
        wrong App ID means those never arrive. Register the driver package as another Android app in the
        <em>same</em> Firebase project and paste its App ID here. Project ID and Sender ID are shared
        automatically.
    </p>
    @php $fcmDriverConfig = json_decode($settings['fcm_app_config_driver'] ?? '{}', true) ?? []; @endphp
    <div class="row">
        <div class="col-md-6">
            <div class="form-group"><label>Driver App ID</label><input type="text" name="fcm_app_config_driver[appId]" class="form-control" placeholder="1:xxxx:android:yyyy (driver package)" value="{{ $fcmDriverConfig['appId'] ?? '' }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Driver API Key (only if different)</label><input type="text" name="fcm_app_config_driver[apiKey]" class="form-control" placeholder="Inherits main API Key when blank" value="{{ $fcmDriverConfig['apiKey'] ?? '' }}"></div>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#testFcmModal">
            <i class="fas fa-paper-plane"></i> Test Push
        </button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-save mr-1"></i> Save FCM Settings</button>
    </div>
</form>
