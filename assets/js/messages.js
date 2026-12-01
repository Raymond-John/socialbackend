(function () {
  var SEED = {
    "maya.chen": {
      name: "Maya Chen",
      avatar: "assets/images/avatar-maya.jpg",
      status: "Active now",
      messages: [
        { from: "them", text: "Are you still walking toward the river?", time: "1:02 PM" },
        { from: "me", text: "Ten minutes away. Save me a seat if you get there first.", time: "1:06 PM" },
        { from: "them", text: "The tram was empty. Come anyway.", time: "1:11 PM" }
      ]
    },
    "jordan.lee": {
      name: "Jordan Lee",
      avatar: "assets/images/avatar-jordan.jpg",
      status: "Active 20m ago",
      messages: [
        { from: "them", text: "I set aside a bag of the cardamom beans.", time: "11:20 AM" },
        { from: "me", text: "I'll come by after the studio.", time: "11:28 AM" }
      ]
    },
    "lena.okoye": {
      name: "Lena Okoye",
      avatar: "assets/images/avatar-lena.jpg",
      status: "Active 1h ago",
      messages: [
        { from: "me", text: "The coast frame from yesterday is the one.", time: "Yesterday" },
        { from: "them", text: "Agreed. I graded it warmer this morning.", time: "Yesterday" }
      ]
    },
    "sofia.alves": {
      name: "Sofia Alves",
      avatar: "assets/images/avatar-sofia.jpg",
      status: "Active yesterday",
      messages: [
        { from: "them", text: "Can you look at the bone buttons before Friday?", time: "Mon" }
      ]
    },
    "noah.kline": {
      name: "Noah Kline",
      avatar: "assets/images/avatar-noah.jpg",
      status: "Active 3h ago",
      messages: [
        { from: "them", text: "Sunday sauce is on. Bring bread.", time: "Sun" },
        { from: "me", text: "I'll bring the good loaf.", time: "Sun" }
      ]
    },
    "nina.berg": {
      name: "Nina Berg",
      avatar: "assets/images/avatar-nina.jpg",
      status: "Active 5h ago",
      messages: [
        { from: "them", text: "That window light at 4 is back. Come shoot?", time: "Fri" }
      ]
    }
  };

  var active = null;

  function onReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  var serverThreads = null;

  function threads() {
    var data = document.getElementById("threadsData");
    if (data) {
      if (!serverThreads) {
        try { serverThreads = JSON.parse(data.textContent); } catch (err) { serverThreads = {}; }
      }
      return serverThreads;
    }
    var saved = Social.readStore("social_threads", {});
    var all = {};
    Object.keys(SEED).forEach(function (id) { all[id] = JSON.parse(JSON.stringify(SEED[id])); });
    Object.keys(saved).forEach(function (id) {
      all[id] = Object.assign({}, all[id] || {}, saved[id]);
    });
    return all;
  }

  function saveThread(id, thread) {
    if (serverThreads) {
      serverThreads[id] = thread;
      return;
    }
    var saved = Social.readStore("social_threads", {});
    saved[id] = thread;
    Social.writeStore("social_threads", saved);
  }

  function postMessage(action, fields, file, done) {
    if (!window.SOCIAL_BOOT || !SOCIAL_BOOT.api) {
      if (done) done({ ok: true });
      return;
    }
    var body = new FormData();
    body.append("action", action);
    body.append("csrf", SOCIAL_BOOT.csrf || "");
    Object.keys(fields || {}).forEach(function (key) {
      if (fields[key] !== undefined && fields[key] !== null) body.append(key, fields[key]);
    });
    if (file) body.append("image", file);
    fetch(SOCIAL_BOOT.api, { method: "POST", body: body, credentials: "same-origin" })
      .then(function (res) { return res.json(); })
      .then(function (json) { if (done) done(json || { ok: false }); })
      .catch(function () { if (done) done({ ok: false, error: "Network error" }); });
  }

  function stamp() {
    return new Date().toLocaleTimeString([], { hour: "numeric", minute: "2-digit" });
  }

  function renderLog(thread) {
    var log = document.getElementById("chatLog");
    var empty = document.getElementById("chatEmpty");
    log.innerHTML = "";
    log.hidden = false;
    empty.hidden = true;
    var day = document.createElement("div");
    day.className = "day-chip";
    day.textContent = "Today";
    log.appendChild(day);
    if (!thread.messages.length) {
      var note = document.createElement("p");
      note.className = "day-chip";
      note.textContent = "No messages yet";
      log.appendChild(note);
    }
    thread.messages.forEach(function (message) {
      var row = document.createElement("div");
      row.className = "bubble-row " + (message.from === "me" ? "mine" : "theirs");
      var bubble = document.createElement("div");
      bubble.className = "bubble " + (message.from === "me" ? "mine" : "theirs");
      if (message.image) {
        var img = document.createElement("img");
        img.src = message.image;
        img.alt = "Attachment";
        bubble.appendChild(img);
      }
      if (message.text) bubble.appendChild(document.createTextNode(message.text));
      var time = document.createElement("time");
      time.textContent = message.time || "";
      bubble.appendChild(time);
      row.appendChild(bubble);
      log.appendChild(row);
    });
    log.scrollTop = log.scrollHeight;
  }

  function selectThread(id) {
    var all = threads();
    var thread = all[id];
    if (!thread) return;
    active = id;
    document.querySelectorAll(".thread").forEach(function (button) {
      button.classList.toggle("is-active", button.dataset.id === id);
      if (button.dataset.id === id) {
        button.classList.remove("is-unread");
        var dot = button.querySelector(".unread-dot");
        if (dot) dot.remove();
      }
    });
    document.getElementById("chatName").textContent = thread.name;
    document.getElementById("chatUser").textContent = id;
    document.getElementById("chatStatus").textContent = thread.status || "Social";
    document.getElementById("chatAvatar").src = thread.avatar;
    document.getElementById("chatProfile").href = "profile.php?u=" + encodeURIComponent(id);
    postMessage("message_read", { username: id });
    renderLog(thread);
    document.getElementById("chatPane").hidden = false;
    if (window.matchMedia("(max-width: 767px)").matches) document.body.classList.add("chat-open");
  }

  function ensureButton(id, thread) {
    var list = document.getElementById("threadList");
    var existing = list.querySelector('.thread[data-id="' + id + '"]');
    if (existing) return existing;
    var button = document.createElement("button");
    button.type = "button";
    button.className = "thread";
    button.dataset.id = id;
    button.innerHTML = '<img class="avatar" alt=""><span><strong></strong><span class="preview"><span></span><time></time></span></span>';
    list.prepend(button);
    existing = button;
    existing.querySelector("img").src = thread.avatar;
    existing.querySelector("strong").textContent = id;
    existing.querySelector(".preview span").textContent = thread.messages.length ? thread.messages[thread.messages.length - 1].text : "New message";
    existing.querySelector("time").textContent = "Now";
    existing.addEventListener("click", function () { selectThread(id); });
    return existing;
  }

  function updatePreview(id, text) {
    var button = document.querySelector('.thread[data-id="' + id + '"]');
    if (!button) return;
    var slot = button.querySelector(".preview span");
    var time = button.querySelector("time");
    if (slot) slot.textContent = text;
    if (time) time.textContent = "Now";
  }

  function send(text, image, file) {
    if (!active) return;
    var all = threads();
    var thread = all[active];
    if (!thread) return;
    var message = { from: "me", text: text || "", time: stamp() };
    if (image) message.image = image;
    thread.messages.push(message);
    thread.status = "Active now";
    saveThread(active, thread);
    updatePreview(active, text || "Photo");
    renderLog(thread);
    if (serverThreads) {
      postMessage("message_send", { username: active, text: text || "" }, file || null, function (res) {
        if (!res.ok) Social.toast(res.error || "Could not send");
      });
    }
  }

  function fillPeople(query) {
    var box = document.getElementById("newMessageList");
    var q = (query || "").trim().toLowerCase();
    box.innerHTML = "";
    Social.directory.filter(function (user) {
      return user.username !== Social.currentUser().username && (!q || user.username.indexOf(q) !== -1 || user.name.toLowerCase().indexOf(q) !== -1);
    }).forEach(function (user) {
      var button = document.createElement("button");
      button.type = "button";
      button.className = "result-row";
      var img = document.createElement("img");
      img.className = "avatar-sm";
      img.src = user.avatar;
      img.alt = "";
      var strong = document.createElement("strong");
      strong.textContent = user.username;
      button.appendChild(img);
      button.appendChild(strong);
      button.addEventListener("click", function () {
        var all = threads();
        if (!all[user.username]) {
          var thread = { name: user.name, avatar: user.avatar, status: "Social", messages: [] };
          saveThread(user.username, thread);
          ensureButton(user.username, thread);
        }
        document.getElementById("newMessage").hidden = true;
        document.body.classList.remove("no-scroll");
        selectThread(user.username);
      });
      box.appendChild(button);
    });
  }

  onReady(function () {
    if (document.body.dataset.page !== "messages" || !window.Social) return;
    var input = document.getElementById("messageInput");
    var sendBtn = document.getElementById("sendMessage");
    document.querySelectorAll(".thread").forEach(function (button) {
      button.addEventListener("click", function () { selectThread(button.dataset.id); });
    });
    var params = new URLSearchParams(window.location.search);
    var requested = params.get("with");
    if (requested) {
      var known = threads()[requested] || null;
      if (!known) {
        var person = Social.directory.filter(function (user) { return user.username === requested; })[0];
        known = {
          name: person ? person.name : requested,
          avatar: person ? person.avatar : "assets/images/avatar-alex.jpg",
          status: "Social",
          messages: []
        };
        saveThread(requested, known);
        ensureButton(requested, known);
      }
      selectThread(requested);
    } else if (window.matchMedia("(min-width: 768px)").matches) {
      var first = document.querySelector(".thread");
      if (first) selectThread(first.dataset.id);
    }

    input.addEventListener("input", function () {
      sendBtn.disabled = input.value.trim().length === 0;
    });
    document.getElementById("composer").addEventListener("submit", function (event) {
      event.preventDefault();
      var text = input.value.trim();
      if (!text) return;
      send(text);
      input.value = "";
      sendBtn.disabled = true;
    });
    document.getElementById("backToInbox").addEventListener("click", function () {
      document.body.classList.remove("chat-open");
    });
    var search = document.getElementById("threadSearch");
    search.addEventListener("input", function () {
      var q = search.value.trim().toLowerCase();
      var shown = 0;
      document.querySelectorAll("#threadList .thread").forEach(function (button) {
        var name = button.dataset.id.toLowerCase();
        var preview = (button.textContent || "").toLowerCase();
        var ok = !q || name.indexOf(q) !== -1 || preview.indexOf(q) !== -1;
        button.hidden = !ok;
        if (ok) shown += 1;
      });
      document.getElementById("threadEmpty").hidden = shown !== 0;
    });
    document.getElementById("requestsBtn").addEventListener("click", function () {
      var pane = document.getElementById("requestPane");
      var list = document.getElementById("threadList");
      var open = pane.hidden;
      pane.hidden = !open;
      list.hidden = open;
    });
    document.querySelectorAll(".js-accept-request").forEach(function (button) {
      button.addEventListener("click", function () {
        postMessage("message_request", { username: button.dataset.user, decision: "accepted" }, null, function (res) {
          if (!res.ok) {
            Social.toast(res.error || "Could not accept");
            return;
          }
          window.location.reload();
        });
      });
    });
    document.querySelectorAll(".js-decline-request").forEach(function (button) {
      button.addEventListener("click", function () {
        postMessage("message_request", { username: button.dataset.user, decision: "declined" }, null, function (res) {
          if (!res.ok) {
            Social.toast(res.error || "Could not delete");
            return;
          }
          window.location.reload();
        });
      });
    });
    var emojis = ["😀", "😂", "😍", "🔥", "✨", "👏", "🖤", "📷", "🌊", "🍜", "🌙", "🎶", "👍", "🙌", "😭", "😎", "🤍", "✈️"];
    var pop = document.getElementById("emojiPop");
    emojis.forEach(function (emoji) {
      var button = document.createElement("button");
      button.type = "button";
      button.textContent = emoji;
      button.addEventListener("click", function () {
        var start = input.selectionStart || input.value.length;
        var end = input.selectionEnd || start;
        input.value = input.value.slice(0, start) + emoji + input.value.slice(end);
        sendBtn.disabled = input.value.trim().length === 0;
        input.focus();
        pop.hidden = true;
      });
      pop.appendChild(button);
    });
    document.getElementById("emojiBtn").addEventListener("click", function () {
      pop.hidden = !pop.hidden;
    });
    document.getElementById("attachBtn").addEventListener("click", function () {
      document.getElementById("attachFile").click();
    });
    document.getElementById("attachFile").addEventListener("change", function () {
      var file = document.getElementById("attachFile").files[0];
      document.getElementById("attachFile").value = "";
      if (!file || file.type.indexOf("image") !== 0) {
        Social.toast("Choose an image to attach");
        return;
      }
      send("", URL.createObjectURL(file), file);
    });
    document.getElementById("infoBtn").addEventListener("click", function () {
      var panel = document.getElementById("infoPanel");
      panel.hidden = !panel.hidden;
    });
    document.getElementById("clearChat").addEventListener("click", function () {
      if (!active) return;
      var all = threads();
      if (!all[active]) return;
      all[active].messages = [];
      saveThread(active, all[active]);
      updatePreview(active, "No messages yet");
      renderLog(all[active]);
      if (serverThreads) {
        postMessage("message_clear", { username: active }, null, function (res) {
          if (!res.ok) Social.toast(res.error || "Could not clear the chat");
        });
      }
      Social.toast("Conversation cleared");
    });
    document.querySelectorAll(".js-new-message").forEach(function (button) {
      button.addEventListener("click", function () {
        document.getElementById("newMessage").hidden = false;
        document.body.classList.add("no-scroll");
        fillPeople("");
      });
    });
    document.getElementById("closeNewMessage").addEventListener("click", function () {
      document.getElementById("newMessage").hidden = true;
      document.body.classList.remove("no-scroll");
    });
    document.getElementById("newMessageSearch").addEventListener("input", function () {
      fillPeople(document.getElementById("newMessageSearch").value);
    });
  });
})();
