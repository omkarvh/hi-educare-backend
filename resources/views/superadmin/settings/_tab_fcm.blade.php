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

    <div class="tab-save-bar text-right">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#testFcmModal">
            <i class="fas fa-paper-plane"></i> Test Push
        </button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-save mr-1"></i> Save FCM Settings</button>
    </div>
</form>
