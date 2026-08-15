document.addEventListener("DOMContentLoaded", function() {
    const launcher = document.getElementById("chatbot-launcher");
    const windowEl = document.getElementById("chatbot-window");
    const closeBtn = document.getElementById("chatbot-close");
    const maxBtn = document.getElementById("chatbot-maximize");
    const msgInput = document.getElementById("chatbot-message-input");
    const sendBtn = document.getElementById("chatbot-send-btn");
    const messagesContainer = document.getElementById("chatbot-messages-log");
    const csrfToken = document.getElementById("chatbot-csrf-token").value;

    let isMaximized = false;

    // Toggle Chatbot window
    launcher.addEventListener("click", () => {
        windowEl.classList.add("open");
        launcher.style.display = "none";
        msgInput.focus();
        
        // Add initial greeting if empty
        if (messagesContainer.children.length === 0) {
            showBotMessage("Hello! I am your ConstruPay HR Assistant. How can I help you today? You can ask me questions about your attendance, leave balances, salary advances, or download your payslips.");
        }
    });

    // Close window
    closeBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        windowEl.classList.remove("open");
        launcher.style.display = "flex";
    });

    // Maximize window toggle
    maxBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        if (!isMaximized) {
            windowEl.classList.add("maximized");
            maxBtn.innerHTML = '<i class="fas fa-compress-alt"></i>';
            isMaximized = true;
        } else {
            windowEl.classList.remove("maximized");
            maxBtn.innerHTML = '<i class="fas fa-expand-alt"></i>';
            isMaximized = false;
        }
    });

    // Send handlers
    sendBtn.addEventListener("click", sendMessage);
    msgInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter") {
            sendMessage();
        }
    });

    function sendMessage() {
        const text = msgInput.value.trim();
        if (text === "") return;

        // Display user message
        appendMessage(text, "user");
        msgInput.value = "";

        // Show typing indicator
        const indicator = showTypingIndicator();

        // AJAX Request
        const formData = new FormData();
        formData.append("message", text);
        formData.append("csrf_token", csrfToken);

        fetch("/construction_payroll/modules/chatbot/chatbot_ajax.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            removeTypingIndicator(indicator);
            if (data.success) {
                showBotMessage(data.response);
            } else {
                showBotMessage("I encountered an issue: " + (data.error || "Unknown error occurred."));
            }
        })
        .catch(err => {
            removeTypingIndicator(indicator);
            showBotMessage("Sorry, I am currently unable to reach the helper services. Please verify your connection.");
        });
    }

    function appendMessage(text, sender) {
        const wrapper = document.createElement("div");
        wrapper.className = `chat-bubble-wrapper ${sender}`;

        const bubble = document.createElement("div");
        bubble.className = "chat-bubble";
        
        if (sender === "user") {
            bubble.textContent = text;
        } else {
            // Render basic markdown tags for bot messages
            bubble.innerHTML = parseMarkdown(text);
        }

        const time = document.createElement("div");
        time.className = "chat-time";
        time.textContent = getCurrentTime();

        wrapper.appendChild(bubble);
        wrapper.appendChild(time);
        messagesContainer.appendChild(wrapper);

        // Auto scroll
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function showBotMessage(text) {
        appendMessage(text, "bot");
    }

    function showTypingIndicator() {
        const wrapper = document.createElement("div");
        wrapper.className = "chat-bubble-wrapper bot id-typing-indicator";

        const bubble = document.createElement("div");
        bubble.className = "chat-bubble";

        const indicator = document.createElement("div");
        indicator.className = "typing-indicator";
        indicator.innerHTML = '<div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>';

        bubble.appendChild(indicator);
        wrapper.appendChild(bubble);
        messagesContainer.appendChild(wrapper);

        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        return wrapper;
    }

    function removeTypingIndicator(el) {
        if (el && el.parentNode) {
            el.parentNode.removeChild(el);
        }
    }

    function getCurrentTime() {
        const now = new Date();
        let hours = now.getHours();
        let minutes = now.getMinutes();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12; // the hour '0' should be '12'
        minutes = minutes < 10 ? '0'+minutes : minutes;
        return hours + ':' + minutes + ' ' + ampm;
    }

    /**
     * Simple parser to map text highlights to HTML tags
     */
    function parseMarkdown(text) {
        // Convert bold blocks **bold** to <strong>bold</strong>
        let html = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        // Convert markdown links: [label](url)
        html = html.replace(/\[(.*?)\]\((.*?)\)/g, '<a href="$2" target="_blank">$1</a>');

        // Convert bullet lines starting with • to lists or nice paragraphs
        const lines = html.split('\n');
        let insideList = false;
        let finalHtml = '';

        for (let line of lines) {
            line = line.trim();
            if (line.startsWith('•')) {
                if (!insideList) {
                    finalHtml += '<ul class="mb-2">';
                    insideList = true;
                }
                finalHtml += `<li>${line.substring(1).trim()}</li>`;
            } else {
                if (insideList) {
                    finalHtml += '</ul>';
                    insideList = false;
                }
                if (line !== '') {
                    finalHtml += `<p class="mb-2">${line}</p>`;
                }
            }
        }
        if (insideList) {
            finalHtml += '</ul>';
        }

        return finalHtml;
    }
});
