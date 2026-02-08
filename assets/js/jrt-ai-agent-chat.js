(function () {
  const STORAGE_KEY = "jrt_ai_agent_chat_history_v1";

  function safeParse(json) {
    try { return JSON.parse(json); } catch (e) { return null; }
  }

  function shouldUseStorage() {
    return !(window.jrtAiAgentChat && Number(jrtAiAgentChat.privacyDisableStorage) === 1);
  }

  function historyEnabled() {
    return !!(window.jrtAiAgentChat && Number(jrtAiAgentChat.historyEnabled) === 1);
  }

  function loadHistory(maxTurns) {
    if (!shouldUseStorage() || !historyEnabled()) return [];
    const raw = localStorage.getItem(STORAGE_KEY);
    const parsed = raw ? safeParse(raw) : null;
    const arr = Array.isArray(parsed) ? parsed : [];
    const maxMsgs = Math.max(2, Math.min(60, (maxTurns || 10) * 2));
    return arr.slice(-maxMsgs);
  }

  function saveHistory(history, maxTurns) {
    if (!shouldUseStorage() || !historyEnabled()) return;
    const maxMsgs = Math.max(2, Math.min(60, (maxTurns || 10) * 2));
    const trimmed = history.slice(-maxMsgs);
    localStorage.setItem(STORAGE_KEY, JSON.stringify(trimmed));
  }

  function qs(root, sel) { return root.querySelector(sel); }

  // Safely convert URLs into clickable links without using innerHTML.
  function linkifyToFragment(text) {
    const frag = document.createDocumentFragment();
    const re = /(https?:\/\/[^\s]+)/g;

    let lastIndex = 0;
    let match;

    const str = String(text || "");

    while ((match = re.exec(str)) !== null) {
      const url = match[0];
      const start = match.index;

      if (start > lastIndex) {
        frag.appendChild(document.createTextNode(str.slice(lastIndex, start)));
      }

      const a = document.createElement("a");
      a.href = url;
      a.target = "_blank";
      a.rel = "noopener noreferrer";
      a.textContent = url;
      frag.appendChild(a);

      lastIndex = start + url.length;
    }

    if (lastIndex < str.length) {
      frag.appendChild(document.createTextNode(str.slice(lastIndex)));
    }

    return frag;
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-jrt-ai-agent-chat]").forEach(function (root) {
      const bubble = qs(root, ".jrt-ai-agent-chat__bubble");
      const panel = qs(root, ".jrt-ai-agent-chat__panel");
      const close = qs(root, ".jrt-ai-agent-chat__close");
      const form = qs(root, "[data-jrt-ai-agent-form]");
      const input = qs(root, ".jrt-ai-agent-chat__input");
      const messages = qs(root, "[data-jrt-ai-agent-messages]");

      const maxTurns = (window.jrtAiAgentChat && jrtAiAgentChat.historyMaxTurns) ? Number(jrtAiAgentChat.historyMaxTurns) : 10;

      // If privacy disables storage, we only keep history in-memory for this page session.
      let history = loadHistory(maxTurns);

      function addMsg(text, who, pushToHistory) {
        const div = document.createElement("div");
        div.className = "jrt-ai-agent-chat__msg jrt-ai-agent-chat__msg--" + who;

        div.appendChild(linkifyToFragment(String(text)));

        messages.appendChild(div);

        if (pushToHistory && historyEnabled()) {
          history.push({
            role: who === "bot" ? "assistant" : "user",
            content: String(text)
          });
          saveHistory(history, maxTurns);
        }

        messages.scrollTop = messages.scrollHeight;
        return div;
      }

      function renderExisting() {
        if (!history.length) return;
        history.forEach(function (m) {
          addMsg(m.content, m.role === "assistant" ? "bot" : "user", false);
        });
        messages.scrollTop = messages.scrollHeight;
      }

      bubble.addEventListener("click", function () {
        panel.hidden = false;
        if (!messages.dataset.rendered) {
          renderExisting();
          messages.dataset.rendered = "1";
        }
        input.focus();
      });

      close.addEventListener("click", function () {
        panel.hidden = true;
      });

      form.addEventListener("submit", async function (e) {
        e.preventDefault();
        const text = (input.value || "").trim();
        if (!text) return;

        addMsg(text, "user", true);
        input.value = "";

        const loading = addMsg("…", "bot", false);

        try {
          const fd = new FormData();
          fd.append("action", "jrt_ai_agent_chat");
          fd.append("nonce", (window.jrtAiAgentChat && jrtAiAgentChat.nonce) ? jrtAiAgentChat.nonce : "");
          fd.append("message", text);

          if (historyEnabled() && shouldUseStorage()) {
            history.slice(-Math.max(2, Math.min(60, maxTurns * 2))).forEach(function (m, idx) {
              fd.append(`history[${idx}][role]`, m.role);
              fd.append(`history[${idx}][content]`, m.content);
            });
          }

          const res = await fetch((window.jrtAiAgentChat && jrtAiAgentChat.ajaxUrl) ? jrtAiAgentChat.ajaxUrl : "", {
            method: "POST",
            body: fd,
            credentials: "same-origin",
          });

          const raw = await res.text();
          let json;

          try {
            json = JSON.parse(raw);
          } catch (e) {
            console.error("Non-JSON response:", raw);
            loading.textContent = "Server returned a non-JSON response. Check console.";
            return;
          }

          if (!json || !json.success) {
            const msg = (json && json.data && json.data.message) ? json.data.message : "Something went wrong.";
            const code = (json && json.data && json.data.code) ? String(json.data.code) : "";

            if (code === "jrt_ai_agent_insufficient_quota") {
              loading.textContent =
                msg +
                "\n\nNote: ChatGPT Plus is separate from the API. You need API billing/credits in your OpenAI Platform account.";
            } else {
              loading.textContent = msg;
            }

            return;
          }

          const replyText = json.data.reply || "No reply.";
          loading.textContent = "";
          loading.appendChild(linkifyToFragment(replyText));

          if (historyEnabled()) {
            history.push({ role: "assistant", content: replyText });
            saveHistory(history, maxTurns);
          }
        } catch (err) {
          console.error(err);
          loading.textContent = "Request failed. Please try again.";
        }

      });
    });
  });
})();
