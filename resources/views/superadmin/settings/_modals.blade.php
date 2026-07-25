@include('superadmin.settings._modal_fcm_guide')

{{-- Test FCM Modal --}}
<div class="modal fade" id="testFcmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white">Test Push Notification</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> Enter a FCM device token to receive a test push notification. You can get this from the app's debug logs after login.</small>
                </div>
                <div class="form-group">
                    <label>FCM Device Token</label>
                    <textarea id="fcm_test_token" class="form-control" rows="3" placeholder="Paste device token here..."></textarea>
                </div>
                <div id="fcm_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="btnSendFcmTest" onclick="sendFcmTest()">
                    <i class="fas fa-paper-plane"></i> Send Test Push
                </button>
            </div>
        </div>
    </div>
</div>
{{-- Test Mail Modal --}}
<div class="modal fade" id="testMailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white">Test Mail Settings</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> This will test the SMTP settings currently entered in the form (even if not yet saved).</small>
                </div>
                <div class="form-group">
                    <label>Recipient Email Address</label>
                    <input type="email" id="mail_test_email" class="form-control" placeholder="Enter test email address...">
                </div>
                <div id="mail_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-info" id="btnSendMailTest" onclick="sendMailTest()">
                    <i class="fas fa-paper-plane"></i> Send Test Mail
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Test Telegram Modal --}}
<div class="modal fade" id="testTelegramModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white">Test Telegram Bot</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> This will use the Bot Token and Chat ID currently entered in the form (even if not yet saved).</small>
                </div>
                <p class="text-sm text-muted">Click "Send Test" to send a test message to the configured Chat ID.</p>
                <div id="telegram_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-info" id="btnSendTelegramTest" onclick="sendTelegramTest()">
                    <i class="fas fa-paper-plane"></i> Send Test
                </button>
            </div>
        </div>
    </div>
</div>
