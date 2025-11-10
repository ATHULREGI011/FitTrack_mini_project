<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

$plan_stmt = $conn->prepare("SELECT up.id AS plan_id, up.coach_id, u.name AS coach_name 
                             FROM user_plans up 
                             JOIN users u ON up.coach_id = u.id 
                             WHERE up.user_id = ? AND up.status = 'active' LIMIT 1");
$plan_stmt->bind_param("i", $user_id);
$plan_stmt->execute();
$plan_result = $plan_stmt->get_result();

if ($plan_result->num_rows === 0) {
    // Set page title and content for layout
    $page_title = "Chat with Coach";
    ob_start();
    ?>
    <div class="container mt-4">
        <div class="no-plan-container">
            <div class="no-plan-card">
                <div class="no-plan-icon">💬</div>
                <h3>No Active Plans Found</h3>
                <p>Subscribe to a plan to start chatting with your coach and begin your fitness journey.</p>
                <a href='choose_coach.php' class="btn btn-primary btn-lg">
                    <i class="fas fa-plus"></i> Subscribe to a Plan
                </a>
            </div>
        </div>
    </div>
    
    <style>
        .no-plan-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 60vh;
        }
        
        .no-plan-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 3rem 2rem;
            text-align: center;
            max-width: 500px;
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg);
            animation: fadeIn 0.5s ease;
        }
        
        .no-plan-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.8;
        }
        
        .no-plan-card h3 {
            color: #F9A826;
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .no-plan-card p {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
    </style>
    <?php
    $page_content = ob_get_clean();
    include("layout.php");
    exit();
}

$plan = $plan_result->fetch_assoc();
$plan_id = $plan['plan_id'];
$coach_id = $plan['coach_id'];
$coach_name = $plan['coach_name'];

// Set page title and content for layout
$page_title = "Chat with Coach";
ob_start();
?>

<div class="chat-container">
    <!-- Chat Header -->
    <div class="chat-header">
        <div class="coach-info">
            <div class="coach-avatar">
                <span><?= strtoupper(substr($coach_name, 0, 2)); ?></span>
            </div>
            <div class="coach-details">
                <h4 class="coach-name"><?= htmlspecialchars($coach_name); ?></h4>
                <div class="coach-status">
                    <span class="status-indicator online"></span>
                    <span class="status-text">Online</span>
                </div>
            </div>
        </div>

    </div>

    <!-- Chat Messages Area -->
    <div class="chat-messages" id="chat-log">
        <!-- Messages will be loaded here -->
    </div>

    <!-- Typing Indicator -->
    <div class="typing-indicator" id="typing-indicator" style="display: none;">
        <div class="typing-animation">
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
        </div>
        <span>Coach is typing...</span>
    </div>

    <!-- Chat Input Area -->
    <div class="chat-input-container">
        <form id="chat-form" enctype="multipart/form-data">
            <div class="input-wrapper">
                <div class="input-actions-left">
                    <label for="fileInput" class="file-upload-btn" title="Attach File">
                        <i class="fas fa-image"></i>
                        <span class="btn-text">Photo</span>
                    </label>
                    <input type="file" name="file" id="fileInput" accept="image/*" style="display: none;">
                    
                    <button type="button" id="emoji-button" class="emoji-btn" title="Add Emoji">
                        <span class="emoji-icon">😀</span>
                        <span class="btn-text">Emoji</span>
                    </button>
                </div>

                <div class="message-input-wrapper">
                    <textarea 
                        name="message" 
                        id="messageInput" 
                        placeholder="Type your message here..." 
                        rows="1"
                    ></textarea>
                </div>

                <div class="input-actions-right">
                    <button type="submit" class="send-btn" title="Send Message">
                        <span class="send-text">Send</span>
                        <i class="fas fa-paper-plane send-icon"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
/* Chat Container Styles */
.chat-container {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 80px);
    background: var(--dark-bg);
    border-radius: 20px;
    margin: 1rem;
    overflow: hidden;
    border: 1px solid var(--border-color);
    backdrop-filter: blur(20px);
    box-shadow: var(--shadow-lg);
}

/* Chat Header */
.chat-header {
    background: var(--card-bg);
    border-bottom: 1px solid var(--border-color);
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    backdrop-filter: blur(20px);
    position: relative;
}

.chat-header::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--primary-gradient);
    opacity: 0.05;
    z-index: -1;
}

.coach-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.coach-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--primary-gradient);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.2rem;
    color: white;
    box-shadow: 0 4px 12px rgba(230, 92, 0, 0.3);
}

.coach-details {
    display: flex;
    flex-direction: column;
}

.coach-name {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
}

.coach-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.25rem;
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    animation: pulse 2s infinite;
}

.status-text {
    font-size: 0.875rem;
    color: var(--text-secondary);
}



/* Chat Messages Area */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    background: var(--dark-bg);
    position: relative;
}

.chat-messages::-webkit-scrollbar {
    width: 6px;
}

.chat-messages::-webkit-scrollbar-track {
    background: transparent;
}

.chat-messages::-webkit-scrollbar-thumb {
    background: var(--primary-gradient);
    border-radius: 3px;
}

.chat-msg {
    display: flex;
    flex-direction: column;
    max-width: 70%;
    animation: messageSlideIn 0.3s ease;
}

.chat-msg.user {
    align-self: flex-end;
    align-items: flex-end;
}

.chat-msg.coach {
    align-self: flex-start;
    align-items: flex-start;
}

.chat-bubble {
    padding: 1rem 1.25rem;
    border-radius: 20px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    color: var(--text-primary);
    font-weight: 500;
    line-height: 1.5;
    position: relative;
    backdrop-filter: blur(10px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.chat-msg.user .chat-bubble {
    background: var(--primary-gradient);
    color: white;
    border-color: transparent;
}

.chat-msg.coach .chat-bubble {
    background: var(--card-bg);
    border-color: var(--border-color);
}

.chat-bubble img {
    max-width: 200px;
    border-radius: 12px;
    margin-top: 0.5rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.timestamp {
    font-size: 0.75rem;
    color: var(--text-secondary);
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Typing Indicator */
.typing-indicator {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    color: var(--text-secondary);
    font-size: 0.875rem;
    background: rgba(255, 255, 255, 0.05);
    border-top: 1px solid var(--border-color);
}

.typing-animation {
    display: flex;
    gap: 0.25rem;
}

.typing-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--text-secondary);
    animation: typingDot 1.4s infinite ease-in-out;
}

.typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

/* Chat Input Area */
.chat-input-container {
    background: var(--card-bg);
    border-top: 1px solid var(--border-color);
    padding: 1.25rem;
    backdrop-filter: blur(20px);
}

.input-wrapper {
    display: flex;
    align-items: flex-end;
    gap: 1rem;
    background: var(--dark-bg);
    border: 1px solid var(--border-color);
    border-radius: 25px;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
}

.input-wrapper:focus-within {
    border-color: #F9A826;
    box-shadow: 0 0 0 3px rgba(230, 92, 0, 0.2);
}

.input-actions-left {
    display: flex;
    gap: 0.5rem;
}

.file-upload-btn,
.emoji-btn {
    height: 40px;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    border: 1px solid var(--border-color);
    background: var(--card-bg);
    color: var(--text-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    font-size: 0.875rem;
    font-weight: 500;
    white-space: nowrap;
}

.file-upload-btn:hover,
.emoji-btn:hover {
    background: var(--primary-gradient);
    color: white;
    border-color: transparent;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(230, 92, 0, 0.3);
}

.btn-text {
    font-size: 0.875rem;
    font-weight: 500;
}

.emoji-icon {
    font-size: 1.1rem;
}

.message-input-wrapper {
    flex: 1;
}

.message-input-wrapper textarea {
    width: 100%;
    border: none;
    background: transparent;
    color: var(--text-primary);
    resize: none;
    outline: none;
    font-size: 1rem;
    line-height: 1.5;
    max-height: 120px;
    min-height: 24px;
    padding: 0.5rem 0;
}

.message-input-wrapper textarea::placeholder {
    color: var(--text-secondary);
}

.send-btn {
    height: 45px;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    border: none;
    background: var(--primary-gradient);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(230, 92, 0, 0.3);
    font-weight: 600;
    font-size: 0.95rem;
    min-width: 80px;
}

.send-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(230, 92, 0, 0.4);
}

.send-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
    box-shadow: 0 2px 6px rgba(230, 92, 0, 0.2);
}

.send-text {
    font-size: 0.95rem;
    font-weight: 600;
}

.send-icon {
    font-size: 0.9rem;
}

/* Emoji Picker */
.emoji-picker {
    position: fixed;
    bottom: 120px;
    right: 50%;
    transform: translateX(50%);
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 1.25rem;
    z-index: 1000;
    backdrop-filter: blur(20px);
    box-shadow: var(--shadow-lg);
    animation: fadeIn 0.3s ease;
    min-width: 280px;
    max-width: 320px;
}

.emoji-picker-header {
    text-align: center;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border-color);
}

.emoji-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 0.5rem;
}

.emoji-grid span {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    cursor: pointer;
    font-size: 1.5rem;
    transition: all 0.2s ease;
    background: rgba(255, 255, 255, 0.05);
}

.emoji-grid span:hover {
    background: var(--primary-gradient);
    transform: scale(1.15);
    box-shadow: 0 4px 12px rgba(230, 92, 0, 0.3);
}

/* Animations */
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

@keyframes messageSlideIn {
    from { 
        opacity: 0; 
        transform: translateY(20px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}

@keyframes typingDot {
    0%, 20%, 80%, 100% {
        transform: scale(0.9);
        opacity: 0.5;
    }
    50% {
        transform: scale(1.2);
        opacity: 1;
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

/* Responsive Design */
@media (max-width: 768px) {
    .chat-container {
        margin: 0.5rem;
        border-radius: 16px;
        height: calc(100vh - 100px);
    }
    
    .chat-header {
        padding: 1rem;
    }
    
    .coach-name {
        font-size: 1.1rem;
    }
    
    .chat-messages {
        padding: 1rem;
    }
    
    .chat-msg {
        max-width: 85%;
    }
    
    .chat-input-container {
        padding: 1rem 0.75rem;
    }
    
    .input-wrapper {
        flex-direction: column;
        gap: 0.75rem;
        padding: 1rem;
    }
    
    .input-actions-left {
        order: 2;
        justify-content: space-between;
    }
    
    .message-input-wrapper {
        order: 1;
        width: 100%;
    }
    
    .input-actions-right {
        order: 3;
        width: 100%;
    }
    
    .send-btn {
        width: 100%;
        justify-content: center;
    }
    
    .file-upload-btn,
    .emoji-btn {
        flex: 1;
        justify-content: center;
    }
    
    .emoji-picker {
        left: 50%;
        right: auto;
        transform: translateX(-50%);
        width: calc(100vw - 40px);
        max-width: 300px;
        bottom: 140px;
    }
}

@media (max-width: 480px) {
    .coach-info {
        gap: 0.75rem;
    }
    
    .coach-avatar {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .emoji-picker {
        width: calc(100vw - 20px);
        max-width: none;
        left: 10px;
        right: 10px;
        transform: none;
    }
}
</style>

<script>
const form = document.getElementById('chat-form');
const chatLog = document.getElementById('chat-log');
const messageInput = document.getElementById('messageInput');
const fileInput = document.getElementById('fileInput');
const emojiButton = document.getElementById('emoji-button');
const planId = <?= $plan_id ?>;

// Auto-resize textarea
messageInput.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = (this.scrollHeight) + 'px';
});

setInterval(fetchMessages, 3000);
fetchMessages();

function fetchMessages() {
    fetch(`chat_actions.php?action=fetch_messages&plan_id=${planId}`)
        .then(res => res.json())
        .then(data => {
            chatLog.innerHTML = '';
            data.forEach(msg => {
                const bubble = document.createElement('div');
                bubble.className = `chat-msg ${msg.sender_id == <?= $user_id ?> ? 'user' : 'coach'}`;
                
                let fileHTML = '';
                if (msg.file_path) {
                    if (msg.file_path.match(/\.(jpeg|jpg|png|gif)$/i)) {
                        fileHTML = `<img src="${msg.file_path}" alt="Attachment">`;
                    } else {
                        fileHTML = `<a href="${msg.file_path}" target="_blank" class="file-attachment">
                            <i class="fas fa-file"></i> View Attachment
                        </a>`;
                    }
                }

                let readStatus = '';
                if (msg.sender_id == <?= $user_id ?>) {
                    if (msg.status === 'seen') {
                        readStatus = '<i class="fas fa-eye" title="Seen"></i>';
                    } else if (msg.status === 'delivered') {
                        readStatus = '<i class="fas fa-check-double" title="Delivered"></i>';
                    } else {
                        readStatus = '<i class="fas fa-check" title="Sent"></i>';
                    }
                }

                let time = new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
                let readAt = msg.read_at ? `<small>Seen ${new Date(msg.read_at).toLocaleTimeString()}</small>` : '';

                bubble.innerHTML = `
                    <div class="chat-bubble">
                        ${msg.message || ''}
                        ${fileHTML}
                    </div>
                    <div class="timestamp">
                        ${time}
                        ${readStatus}
                        ${readAt}
                    </div>
                `;
                chatLog.appendChild(bubble);
            });
            chatLog.scrollTop = chatLog.scrollHeight;
        })
        .catch(error => {
            console.error('Error fetching messages:', error);
        });
}

form.addEventListener('submit', e => {
    e.preventDefault();
    const formData = new FormData(form);
    formData.append("action", "send_message");
    formData.append("plan_id", planId);

    // Disable send button temporarily
    const sendBtn = form.querySelector('.send-btn');
    sendBtn.disabled = true;

    fetch('chat_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(response => {
        messageInput.value = '';
        messageInput.style.height = 'auto';
        fileInput.value = '';
        sendBtn.disabled = false;
        fetchMessages();
    })
    .catch(error => {
        console.error('Error sending message:', error);
        sendBtn.disabled = false;
    });
});

messageInput.addEventListener('input', () => {
    fetch('chat_actions.php?action=typing', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `plan_id=${planId}&typing=true`
    });
});

// Enhanced emoji picker
emojiButton.addEventListener('click', (e) => {
    e.preventDefault();
    const existingPicker = document.querySelector('.emoji-picker');
    if (existingPicker) {
        existingPicker.remove();
        return;
    }

    const emojis = [
        '😀', '😂', '😍', '🤔', '👍', '❤️', 
        '🎉', '🔥', '🙏', '😊', '💪', '🏋️', 
        '🥗', '💯', '⚡', '👌', '🚀', '💙'
    ];
    
    const emojiContainer = document.createElement('div');
    emojiContainer.className = 'emoji-picker';
    
    const header = document.createElement('div');
    header.className = 'emoji-picker-header';
    header.textContent = '🎯 Choose an Emoji';
    emojiContainer.appendChild(header);
    
    const emojiGrid = document.createElement('div');
    emojiGrid.className = 'emoji-grid';
    
    emojis.forEach(emoji => {
        const emojiEl = document.createElement('span');
        emojiEl.textContent = emoji;
        emojiEl.title = emoji;
        emojiEl.addEventListener('click', () => {
            messageInput.value += emoji;
            messageInput.focus();
            emojiContainer.remove();
        });
        emojiGrid.appendChild(emojiEl);
    });
    
    emojiContainer.appendChild(emojiGrid);
    document.body.appendChild(emojiContainer);
    
    // Close emoji picker when clicking outside
    document.addEventListener('click', function closePicker(e) {
        if (!emojiContainer.contains(e.target) && e.target !== emojiButton && !emojiButton.contains(e.target)) {
            emojiContainer.remove();
            document.removeEventListener('click', closePicker);
        }
    });
});

// File upload preview and feedback
fileInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const fileBtn = document.querySelector('.file-upload-btn');
    
    if (file) {
        // Show selected file name
        const btnText = fileBtn.querySelector('.btn-text');
        const originalText = btnText.textContent;
        btnText.textContent = file.name.length > 10 ? file.name.substring(0, 10) + '...' : file.name;
        fileBtn.style.background = 'var(--primary-gradient)';
        fileBtn.style.color = 'white';
        
        // Reset after a delay or when form is submitted
        setTimeout(() => {
            btnText.textContent = originalText;
            fileBtn.style.background = '';
            fileBtn.style.color = '';
        }, 3000);
    }
});

// Keyboard shortcuts
messageInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        form.dispatchEvent(new Event('submit'));
    }
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>