<?php
// chat_modal.php - Modal chat
?>
<div class="modal fade" id="chatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-comment-dots"></i> <span id="chatModalTitle">Nhắn tin</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="chat-container" style="height: 500px; display: flex; flex-direction: column;">
                    <div class="chat-header p-3 border-bottom bg-light">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-car fa-2x text-primary me-2"></i>
                            <div>
                                <strong id="chatCarTitle">Đang tải...</strong><br>
                                <small class="text-muted" id="chatSellerInfo">Đang trò chuyện</small>
                            </div>
                        </div>
                    </div>
                    <div class="chat-messages flex-grow-1 p-3 overflow-auto" id="chatMessages" style="max-height: 350px; min-height: 350px; background: #f8f9fa;">
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-spinner fa-spin"></i> Đang tải tin nhắn...
                        </div>
                    </div>
                    <div class="chat-input p-3 border-top bg-white">
                        <form id="chatForm" class="d-flex gap-2">
                            <input type="hidden" id="chatCarId" value="">
                            <input type="hidden" id="chatReceiverId" value="">
                            <input type="text" id="chatMessage" class="form-control" placeholder="Nhập tin nhắn..." autocomplete="off">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Gửi
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.chat-messages::-webkit-scrollbar {
    width: 6px;
}
.chat-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
}
.chat-messages::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}
.message-item {
    margin-bottom: 15px;
    display: flex;
}
.message-sent {
    justify-content: flex-end;
}
.message-received {
    justify-content: flex-start;
}
.message-bubble {
    max-width: 70%;
    padding: 10px 15px;
    border-radius: 18px;
    position: relative;
    word-wrap: break-word;
}
.message-sent .message-bubble {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom-right-radius: 5px;
}
.message-received .message-bubble {
    background: white;
    border: 1px solid #e1e8ed;
    color: #333;
    border-bottom-left-radius: 5px;
}
.message-time {
    font-size: 10px;
    margin-top: 5px;
    opacity: 0.7;
}
.notification-toast {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    z-index: 10000;
    animation: slideIn 0.3s ease;
    cursor: pointer;
}
@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>

<script>
let chatInterval = null;
let lastMessageCount = 0;

// Hàm mở modal chat
window.openChatModal = function(carId, sellerId, sellerName, carTitle) {
    document.getElementById('chatModalTitle').innerHTML = `Nhắn tin với ${sellerName}`;
    document.getElementById('chatCarTitle').innerHTML = carTitle;
    document.getElementById('chatSellerInfo').innerHTML = `Đang trò chuyện với ${sellerName}`;
    document.getElementById('chatCarId').value = carId;
    document.getElementById('chatReceiverId').value = sellerId;
    
    document.getElementById('chatMessages').innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Đang tải tin nhắn...</div>';
    document.getElementById('chatMessage').value = '';
    lastMessageCount = 0;
    
    loadChatMessages(carId, sellerId);
    
    var chatModal = new bootstrap.Modal(document.getElementById('chatModal'));
    chatModal.show();
    
    startChatPolling(carId, sellerId);
};

function startChatPolling(carId, otherId) {
    if(chatInterval) clearInterval(chatInterval);
    chatInterval = setInterval(function() {
        if(document.getElementById('chatModal').classList.contains('show')) {
            loadChatMessages(carId, otherId);
        }
    }, 3000);
}

// Load tin nhắn - ĐÃ SỬA: CHỈ THÔNG BÁO KHI NHẬN TIN NHẮN
function loadChatMessages(carId, otherId) {
    fetch(`get_messages.php?car_id=${carId}&other_id=${otherId}&t=${Date.now()}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                const currentUserId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0; ?>;
                const newCount = data.messages.length;
                
                // Kiểm tra tin nhắn mới
                if(newCount > lastMessageCount && lastMessageCount > 0) {
                    // Lấy tin nhắn mới nhất
                    const latestMessage = data.messages[data.messages.length - 1];
                    // CHỈ THÔNG BÁO NẾU TIN NHẮN KHÔNG PHẢI DO MÌNH GỬI
                    if(latestMessage && latestMessage.sender_id != currentUserId) {
                        playNotificationSound();
                        showNotification('Tin nhắn mới!', 'Bạn vừa nhận được tin nhắn mới');
                    }
                }
                lastMessageCount = newCount;
                renderChatMessages(data.messages);
            }
        })
        .catch(error => console.error('Fetch error:', error));
}

function renderChatMessages(messages) {
    const container = document.getElementById('chatMessages');
    const currentUserId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0; ?>;
    
    if(!messages || messages.length === 0) {
        container.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-comment fa-3x mb-3"></i><br>Chưa có tin nhắn nào</div>';
        return;
    }
    
    let html = '';
    messages.forEach(msg => {
        const isSent = msg.sender_id == currentUserId;
        const time = new Date(msg.created_at).toLocaleString('vi-VN');
        
        html += `
            <div class="message-item ${isSent ? 'message-sent' : 'message-received'}">
                <div class="message-bubble">
                    <div class="message-text">${escapeHtml(msg.message)}</div>
                    <div class="message-time">${time}</div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Thông báo
function showNotification(title, message) {
    const toast = document.createElement('div');
    toast.className = 'notification-toast';
    toast.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-comment-dots me-2"></i>
            <div>
                <div class="fw-bold">${title}</div>
                <div class="small">${message}</div>
            </div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
    toast.onclick = () => toast.remove();
}

function playNotificationSound() {
    try {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if(AudioContext) {
            const audioCtx = new AudioContext();
            const oscillator = audioCtx.createOscillator();
            const gainNode = audioCtx.createGain();
            oscillator.connect(gainNode);
            gainNode.connect(audioCtx.destination);
            oscillator.frequency.value = 800;
            gainNode.gain.value = 0.2;
            oscillator.start();
            gainNode.gain.exponentialRampToValueAtTime(0.00001, audioCtx.currentTime + 0.3);
            oscillator.stop(audioCtx.currentTime + 0.3);
        }
    } catch(e) {}
}

// Gửi tin nhắn
document.addEventListener('DOMContentLoaded', function() {
    const chatForm = document.getElementById('chatForm');
    if(chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const carId = document.getElementById('chatCarId').value;
            const receiverId = document.getElementById('chatReceiverId').value;
            const message = document.getElementById('chatMessage').value.trim();
            
            if(!message) return;
            
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang gửi...';
            
            fetch('send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `receiver_id=${receiverId}&car_id=${carId}&message=${encodeURIComponent(message)}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    document.getElementById('chatMessage').value = '';
                    loadChatMessages(carId, receiverId);
                } else {
                    Swal.fire('Lỗi', data.message, 'error');
                }
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Gửi';
            });
        });
    }
});

// Nhấn Enter để gửi
document.addEventListener('DOMContentLoaded', function() {
    const messageInput = document.getElementById('chatMessage');
    if(messageInput) {
        messageInput.addEventListener('keypress', function(e) {
            if(e.key === 'Enter') {
                e.preventDefault();
                const form = document.getElementById('chatForm');
                if(form) form.dispatchEvent(new Event('submit'));
            }
        });
    }
});

// Dừng polling khi đóng modal
document.addEventListener('DOMContentLoaded', function() {
    const chatModal = document.getElementById('chatModal');
    if(chatModal) {
        chatModal.addEventListener('hidden.bs.modal', function() {
            if(chatInterval) {
                clearInterval(chatInterval);
                chatInterval = null;
            }
            lastMessageCount = 0;
        });
    }
});
</script>