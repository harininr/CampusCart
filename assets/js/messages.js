// CampusCart – messages.js

document.addEventListener('DOMContentLoaded', () => {
    const chatMessages = document.getElementById('chatMessages');
    const chatForm = document.getElementById('chatForm');
    const chatInput = document.getElementById('chatInput');
    
    if (!chatMessages) return; // Not on chat window

    const convId = document.getElementById('convId').value;
    let lastMessageId = 0;
    let isFetching = false;
    let pollingInterval = null;

    // Helper: format date
    const formatTime = (dateStr) => {
        const d = new Date(dateStr);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    };

    // Helper: Escape HTML
    const escapeHTML = (str) => {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    };

    // Auto-scroll
    const scrollToBottom = () => {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    // Render a single message
    const renderMessage = (msg, currentUserId) => {
        const isSent = parseInt(msg.sender_id) === parseInt(currentUserId);
        const wrapper = document.createElement('div');
        wrapper.className = `msg-wrapper ${isSent ? 'sent' : 'received'}`;
        
        wrapper.innerHTML = `
            <div class="msg-bubble">${escapeHTML(msg.message)}</div>
            <div class="msg-time">${formatTime(msg.created_at)}</div>
        `;
        return wrapper;
    };

    // Fetch messages
    const fetchMessages = async (initial = false) => {
        if (isFetching) return;
        isFetching = true;

        try {
            const res = await fetch(`../api/chat.php?action=fetch&conv_id=${convId}&last_id=${lastMessageId}`);
            const data = await res.json();

            if (data.status === 'success') {
                if (initial) {
                    chatMessages.innerHTML = ''; // Clear loading
                }
                
                if (data.messages.length > 0) {
                    let scrolledToBottom = false;
                    // Check if user is currently near bottom
                    if (chatMessages.scrollHeight - chatMessages.scrollTop <= chatMessages.clientHeight + 50) {
                        scrolledToBottom = true;
                    }

                    data.messages.forEach(msg => {
                        chatMessages.appendChild(renderMessage(msg, data.current_user_id));
                        lastMessageId = Math.max(lastMessageId, parseInt(msg.id));
                    });

                    // Scroll down if it was an initial load or if user was already at bottom
                    if (initial || scrolledToBottom) {
                        scrollToBottom();
                    }
                } else if (initial) {
                    chatMessages.innerHTML = `<div class="loading-messages">No messages yet. Send a message to start!</div>`;
                }
            }
        } catch (error) {
            console.error("Error fetching messages:", error);
        } finally {
            isFetching = false;
        }
    };

    // Send message
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = chatInput.value.trim();
        if (!message) return;

        chatInput.value = '';
        chatInput.disabled = true;

        const formData = new FormData();
        formData.append('action', 'send');
        formData.append('conv_id', convId);
        formData.append('message', message);

        try {
            const res = await fetch('../api/chat.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.status === 'success') {
                await fetchMessages();
                scrollToBottom();
            } else {
                alert(data.message || 'Failed to send message');
            }
        } catch (error) {
            console.error("Error sending message:", error);
        } finally {
            chatInput.disabled = false;
            chatInput.focus();
        }
    });

    // Initial load
    fetchMessages(true);

    // Start polling every 3 seconds
    pollingInterval = setInterval(() => fetchMessages(), 3000);
});
