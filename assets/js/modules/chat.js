(function () {
  const initializeChat = () => {
    const page = document.querySelector('[data-chat-page]');
    if (!page) return;
    if (page.dataset.chatInitialized === '1') return;
    page.dataset.chatInitialized = '1';
    const container = page.querySelector('[data-chat-messages]');
    if (!container) return;
    container.scrollTop = container.scrollHeight;
    const currentUserId = page.dataset.currentUserId;
    const renderMessages = (messages) => {
      container.replaceChildren();
      messages.forEach((message) => {
        const article = document.createElement('article');
        article.className = `chat-message ${String(message.user_id) === String(currentUserId) ? 'is-own' : ''}`;
        const nameParts = String(message.name).trim().split(/\s+/).filter(Boolean);
        const initials = nameParts.length
          ? `${nameParts[0][0]}${nameParts.length > 1 ? nameParts[nameParts.length - 1][0] : ''}`.toUpperCase()
          : '?';
        const avatar = document.createElement('span');
        avatar.className = 'chat-avatar';
        avatar.textContent = initials;
        const content = document.createElement('div');
        content.className = 'chat-message-content';
        const author = document.createElement('strong');
        author.textContent = message.name;
        const role = document.createElement('small');
        role.textContent = ` ${message.role_name}`;
        author.append(role);
        const body = document.createElement('p');
        body.textContent = message.message;
        const time = document.createElement('time');
        const date = new Date(message.created_at.replace(' ', 'T'));
        time.textContent = Number.isNaN(date.getTime()) ? message.created_at : date.toLocaleString();
        content.append(author, body, time);
        if (message.seen_names) {
          const seen = document.createElement('span');
          seen.className = 'chat-seen';
          seen.textContent = `Seen by ${message.seen_names}`;
          content.append(seen);
        }
        article.append(avatar, content);
        container.append(article);
      });
      container.scrollTop = container.scrollHeight;
    };
    const composeForm = page.querySelector('.chat-compose');
    const textarea = composeForm ? composeForm.querySelector('textarea[name="message"]') : null;
    if (textarea) {
      const resizeTextarea = () => {
        textarea.style.height = 'auto';
        textarea.style.height = `${Math.min(textarea.scrollHeight, 180)}px`;
      };
      textarea.addEventListener('input', resizeTextarea);
      textarea.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
          event.preventDefault();
          if (textarea.value.trim()) composeForm.requestSubmit();
        }
      });
      resizeTextarea();
    }
    const actionsUrl = composeForm ? composeForm.action : '';
    const messagesUrl = actionsUrl ? actionsUrl.replace(/\/actions\.php$/, '/chat-messages.php') : '/chat-messages.php';
    const refresh = () => fetch(messagesUrl, { credentials: 'same-origin' })
      .then((response) => response.ok ? response.json() : null)
      .then((data) => { if (data?.messages) renderMessages(data.messages); })
      .catch(() => {});

    if (composeForm) {
      composeForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        event.stopPropagation();
        const message = textarea?.value.trim() || '';
        if (!message) return;
        const sendButton = composeForm.querySelector('[type="submit"]');
        if (sendButton) sendButton.disabled = true;
        try {
          const response = await window.appFetch(messagesUrl, {
            method: 'POST',
            body: new FormData(composeForm),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          });
          if (!response.ok) throw new Error(`Chat send failed (${response.status})`);
          textarea.value = '';
          textarea.style.height = 'auto';
          await refresh();
        } catch (error) {
          console.error(error);
          window.showFlash?.('danger', 'Message could not be sent.');
        } finally {
          if (sendButton) sendButton.disabled = false;
          textarea?.focus();
        }
      });
    }

    if (page.dataset.chatRefreshId) {
      window.clearInterval(Number(page.dataset.chatRefreshId));
    }
    refresh();
    page.dataset.chatRefreshId = String(window.setInterval(refresh, 3000));
  };
  window.addEventListener('ham:before-page-change', () => {
    document.querySelectorAll('[data-chat-refresh-id]').forEach((page) => {
      window.clearInterval(Number(page.dataset.chatRefreshId));
      delete page.dataset.chatRefreshId;
    });
  });
  window.addEventListener('ham:page-loaded', initializeChat);
  initializeChat();
})();
