const messagesEl = document.getElementById('messages');
const welcomeEl = document.getElementById('welcome');
const chatForm = document.getElementById('chatForm');
const messageInput = document.getElementById('messageInput');
const sendBtn = document.getElementById('sendBtn');
const newChatBtn = document.getElementById('newChatBtn');
const reasoningToggle = document.getElementById('reasoningToggle');

let conversation = [];
let busy = false;

function hideWelcome() {
    if (welcomeEl) welcomeEl.style.display = 'none';
}

function escapeHtml(text) {
    const d = document.createElement('div');
    d.textContent = text;
    return d.innerHTML;
}

function addMessage(role, text, extra = '') {
    const wrap = document.createElement('div');
    wrap.className = `message ${role}`;
    wrap.innerHTML = `
        <div class="message-avatar">${role === 'user' ? 'You' : 'AI'}</div>
        <div class="message-body">
            <div class="message-role">${role === 'user' ? 'You' : 'Gemma'}</div>
            <div class="message-content">
                ${extra}
                <div class="message-text">${escapeHtml(text)}</div>
            </div>
        </div>
    `;
    messagesEl.appendChild(wrap);
    messagesEl.scrollTop = messagesEl.scrollHeight;
    return wrap;
}

function showTyping() {
    const el = addMessage('assistant', '');
    el.querySelector('.message-text').innerHTML =
        '<div class="typing-indicator"><span></span><span></span><span></span></div>';
    el.dataset.typing = '1';
    return el;
}

function removeTyping() {
    const el = messagesEl.querySelector('[data-typing="1"]');
    if (el) el.remove();
}

async function sendMessage(text) {
    const msg = text.trim();
    if (!msg || busy) return;

    hideWelcome();
    addMessage('user', msg);
    conversation.push({ role: 'user', content: msg });

    messageInput.value = '';
    messageInput.style.height = 'auto';
    busy = true;
    sendBtn.disabled = true;
    showTyping();

    try {
        // OpenRouter API call via PHP proxy (same as quickstart)
        const res = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                messages: conversation,
                reasoning: reasoningToggle.checked,
            }),
        });

        const data = await res.json();
        removeTyping();

        if (!res.ok || data.error) {
            throw new Error(data.error || 'Request failed');
        }

        const choice = data.choices?.[0];
        const message = choice?.message;

        if (!message?.content) {
            throw new Error('Model ne koi jawab nahi diya. Dubara try karo.');
        }

        let extra = '';
        let reasoning = message.reasoning || '';

        if (Array.isArray(message.reasoning_details)) {
            for (const d of message.reasoning_details) {
                if (d.text) reasoning += d.text;
            }
        }

        if (reasoning && reasoningToggle.checked) {
            extra = `<div class="reasoning-block">
                <div class="reasoning-label">Reasoning</div>
                <div class="reasoning-text">${escapeHtml(reasoning)}</div>
            </div>`;
        }

        const wrap = addMessage('assistant', message.content, extra);

        if (data.usage) {
            const meta = document.createElement('div');
            meta.className = 'usage-meta';
            meta.textContent = `${data.model || ''} · ${data.usage.total_tokens || 0} tokens`;
            wrap.querySelector('.message-body').appendChild(meta);
        }

        const assistantMsg = { role: 'assistant', content: message.content };
        if (message.reasoning_details) {
            assistantMsg.reasoning_details = message.reasoning_details;
        }
        conversation.push(assistantMsg);

    } catch (err) {
        removeTyping();
        const wrap = addMessage('assistant', err.message || 'Kuch galat ho gaya. Dubara try karo.');
        wrap.querySelector('.message-text').classList.add('error-text');
    } finally {
        busy = false;
        sendBtn.disabled = false;
        messageInput.focus();
    }
}

chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    sendMessage(messageInput.value);
});

messageInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage(messageInput.value);
    }
});

messageInput.addEventListener('input', () => {
    messageInput.style.height = 'auto';
    messageInput.style.height = Math.min(messageInput.scrollHeight, 160) + 'px';
});

newChatBtn.addEventListener('click', () => {
    conversation = [];
    messagesEl.innerHTML = '';
    if (welcomeEl) {
        welcomeEl.style.display = 'block';
        messagesEl.appendChild(welcomeEl);
    }
});

document.querySelectorAll('.suggestion').forEach((btn) => {
    btn.addEventListener('click', () => sendMessage(btn.dataset.prompt || ''));
});

messageInput.focus();
