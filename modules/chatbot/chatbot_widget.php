<?php
// Ensure this file is included within an active session context
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../helpers/AuthHelper.php';

// Only load if user is logged in
if (AuthHelper::isLoggedIn()):
    $csrf_token = AuthHelper::generateCsrfToken();
?>
    <!-- Chatbot Widget Stylesheet -->
    <link rel="stylesheet" href="/construction_payroll/modules/chatbot/assets/chatbot.css">

    <!-- Chat Launcher Button -->
    <div id="chatbot-launcher">
        <img src="/construction_payroll/modules/chatbot/assets/chatbot_icon.svg" alt="Chatbot Launcher">
    </div>

    <!-- Chatbot Main Window -->
    <div id="chatbot-window">
        <input type="hidden" id="chatbot-csrf-token" value="<?php echo $csrf_token; ?>">
        
        <!-- Header -->
        <div class="chatbot-header">
            <div class="chatbot-header-info">
                <i class="fas fa-robot text-white"></i>
                <div>
                    <h6 class="chatbot-header-title">ConstruPay HR Assistant</h6>
                    <p class="chatbot-header-subtitle"><span class="badge bg-success p-1 rounded-circle" style="width:6px;height:6px;display:inline-block;vertical-align:middle;margin-right:4px;"></span> Online Helpdesk</p>
                </div>
            </div>
            <div class="chatbot-header-actions">
                <button type="button" id="chatbot-maximize" title="Maximize Window"><i class="fas fa-expand-alt"></i></button>
                <button type="button" id="chatbot-close" title="Minimize/Close Window"><i class="fas fa-times"></i></button>
            </div>
        </div>

        <!-- Messages Area -->
        <div class="chatbot-messages" id="chatbot-messages-log">
            <!-- Messages populated dynamically via JS -->
        </div>

        <!-- Input Area -->
        <div class="chatbot-footer">
            <div class="chatbot-input-group">
                <input type="text" id="chatbot-message-input" placeholder="Type your question here..." autocomplete="off">
                <button type="button" id="chatbot-send-btn" title="Send Message">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Chatbot Widget Script -->
    <script src="/construction_payroll/modules/chatbot/assets/chatbot.js"></script>
<?php endif; ?>
