(function () {
  function apiMode() {
    return !!(window.SOCIAL_BOOT && window.SOCIAL_BOOT.api);
  }

  function api(action, fields, done) {
    var body = new FormData();
    body.append("action", action);
    body.append("csrf", window.SOCIAL_BOOT.csrf || "");
    Object.keys(fields || {}).forEach(function (key) {
      var value = fields[key];
      if (value === undefined || value === null) return;
      if (Array.isArray(value) || (typeof FileList !== "undefined" && value instanceof FileList)) {
        Array.prototype.forEach.call(value, function (item) {
          body.append(key.slice(-2) === "[]" ? key : key + "[]", item);
        });
        return;
      }
      body.append(key, value);
    });
    fetch(window.SOCIAL_BOOT.api, { method: "POST", body: body, credentials: "same-origin" })
      .then(function (res) { return res.json(); })
      .then(function (json) { if (done) done(json || { ok: false }); })
      .catch(function () { if (done) done({ ok: false, error: "Network error" }); });
  }

  var DIRECTORY = (window.SOCIAL_BOOT && Array.isArray(window.SOCIAL_BOOT.directory)) ? window.SOCIAL_BOOT.directory : [
    { username: "alexmorgan", name: "Alex Morgan", avatar: "assets/images/avatar-alex.jpg", note: "Product designer", followers: "1,284", following: "312", posts: "36", bio: "Product designer.\nWalking cities and collecting light.", website: "alexmorgan.design", email: "alex@social.app" },
    { username: "maya.chen", name: "Maya Chen", avatar: "assets/images/avatar-maya.jpg", note: "Followed by jordan.lee", followers: "48.2k", following: "401", posts: "128", bio: "Cities, trains, late light.\nLisbon for now.", website: "mayachen.co", verified: true },
    { username: "jordan.lee", name: "Jordan Lee", avatar: "assets/images/avatar-jordan.jpg", note: "Coffee and kitchens", followers: "12.4k", following: "280", posts: "86", bio: "Roaster upstairs, kitchen downstairs.", website: "jordanlee.kitchen" },
    { username: "lena.okoye", name: "Lena Okoye", avatar: "assets/images/avatar-lena.jpg", note: "Coastal film", followers: "90.1k", following: "166", posts: "210", bio: "Film stills from the water's edge.", website: "lenaokoye.com", verified: true },
    { username: "noah.kline", name: "Noah Kline", avatar: "assets/images/avatar-noah.jpg", note: "Suggested for you", followers: "3,402", following: "510", posts: "54", bio: "Sunday cooking, weekday walks." },
    { username: "sofia.alves", name: "Sofia Alves", avatar: "assets/images/avatar-sofia.jpg", note: "Atelier notes", followers: "22.8k", following: "340", posts: "143", bio: "Clothes cut slowly.\nStudio in Porto.", website: "sofia-alves.com" },
    { username: "ethan.brooks", name: "Ethan Brooks", avatar: "assets/images/avatar-ethan.jpg", note: "Night drives", followers: "8,910", following: "190", posts: "77", bio: "Short films shot from the passenger seat." },
    { username: "aria.patel", name: "Aria Patel", avatar: "assets/images/avatar-aria.jpg", note: "New to SOCIAL", followers: "640", following: "88", posts: "19", bio: "Gardens, markets, sketchbooks." },
    { username: "leo.martin", name: "Leo Martin", avatar: "assets/images/avatar-leo.jpg", note: "Architecture", followers: "15.6k", following: "220", posts: "98", bio: "Rooms, streets, and the light between them.", website: "leomartin.studio" },
    { username: "priya.shah", name: "Priya Shah", avatar: "assets/images/avatar-priya.jpg", note: "Follows you", followers: "5,221", following: "301", posts: "61", bio: "Table settings and travel notes." },
    { username: "sam.okonkwo", name: "Sam Okonkwo", avatar: "assets/images/avatar-sam.jpg", note: "Suggested for you", followers: "2,104", following: "455", posts: "40", bio: "Music, nights out, quiet mornings." },
    { username: "nina.berg", name: "Nina Berg", avatar: "assets/images/avatar-nina.jpg", note: "Popular", followers: "31.4k", following: "198", posts: "176", bio: "Portraits with the window open.", verified: true }
  ];

  var COMMENTS = {
    p1: [
      { user: "jordan.lee", text: "The light in this is unreal.", time: "1h" },
      { user: "noah.kline", text: "Sending this to everyone who needs a trip.", time: "54m" }
    ],
    p2: [
      { user: "sofia.alves", text: "That cardamom note sounds perfect.", time: "3h" }
    ],
    p3: [
      { user: "maya.chen", text: "I can hear how quiet it was.", time: "5h" }
    ],
    p4: [
      { user: "priya.shah", text: "Three hours well spent.", time: "6h" }
    ],
    p5: [
      { user: "lena.okoye", text: "The pocket move makes the whole coat.", time: "1d" }
    ],
    p6: [
      { user: "sam.okonkwo", text: "The score on this drive is stuck in my head.", time: "1d" }
    ],
    r1: [{ user: "aria.patel", text: "Play this again.", time: "3h" }],
    r2: [{ user: "leo.martin", text: "The framing is so calm.", time: "6h" }],
    r3: [{ user: "nina.berg", text: "Need this energy tomorrow.", time: "1d" }],
    r4: [{ user: "ethan.brooks", text: "Saved for the weekend.", time: "2d" }]
  };

  var ABOUT = {
    about: ["SOCIAL is a photo-sharing app backed by PHP and MySQL.", "Accounts, posts, likes, comments, follows, and messages are stored in the database."],
    help: ["Move through the feed, explore, reels, messages, notifications, a profile, and settings.", "Create a post, like a photo, follow someone, or send a message. Those actions are saved to your account."],
    privacy: ["Likes, follows, messages, and profile edits are stored with your account.", "Log out ends the session on this browser. A private account hides posts from people you have not approved."],
    terms: ["This is an independent photo-sharing app.", "It is not connected to Instagram."],
    locations: ["Places named in the feed are part of the sample captions.", "The photographs are stock images saved in this project."],
    language: ["The interface is written in English.", "You can save a language preference in Settings. The copy stays in English in this demo."]
  };

  var createFiles = [];
  var createIndex = 0;
  var MAX_POST_FILES = 10;
  var createStep = 1;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function readStore(key, fallback) {
    try {
      var raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (err) {
      return fallback;
    }
  }

  function writeStore(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
      return true;
    } catch (err) {
      return false;
    }
  }

  function controlState() {
    if (apiMode()) {
      var remote = window.SOCIAL_BOOT.control || {};
      return {
        announcement: remote.announcement || "",
        maintenance: !!remote.maintenance,
        signups: remote.signups !== false,
        hidden: remote.hidden || [],
        featured: remote.featured || [],
        captions: remote.captions || {},
        users: remote.users || {},
        removedComments: remote.removedComments || []
      };
    }
    var saved = readStore("social_control", {});
    return {
      announcement: saved.announcement || "",
      maintenance: !!saved.maintenance,
      signups: saved.signups !== false,
      hidden: saved.hidden || [],
      featured: saved.featured || [],
      captions: saved.captions || {},
      users: saved.users || {},
      removedComments: saved.removedComments || []
    };
  }

  function userFlags(username) {
    return controlState().users[username] || {};
  }

  function isSuspended(username) {
    return !!userFlags(username).suspended;
  }

  function directoryUser(username) {
    var found = null;
    for (var i = 0; i < DIRECTORY.length; i++) {
      if (DIRECTORY[i].username === username) found = DIRECTORY[i];
    }
    if (!found) return null;
    var copy = Object.assign({}, found);
    var flags = userFlags(username);
    if (typeof flags.verified === "boolean") copy.verified = flags.verified;
    if (flags.suspended) copy.suspended = true;
    return copy;
  }

  function currentUser() {
    if (apiMode() && window.SOCIAL_BOOT.me) return Object.assign({}, window.SOCIAL_BOOT.me);
    var session = readStore("social_session", null);
    var edits = readStore("social_profile", {});
    var username = (session && session.username) || edits.username || "alexmorgan";
    var base = directoryUser(username) || {
      username: username,
      name: (session && session.name) || username,
      avatar: "assets/images/avatar-alex.jpg",
      bio: "",
      website: "",
      email: "",
      followers: "1",
      following: "0",
      posts: "0"
    };
    var merged = Object.assign({}, base);
    var ownsEdits = !session || !edits.username || edits.username === username;
    if (ownsEdits) {
      ["name", "bio", "website", "email", "avatar"].forEach(function (key) {
        if (edits[key]) merged[key] = edits[key];
      });
    }
    merged.username = username;
    return merged;
  }

  function formatCount(n) {
    n = Number(n) || 0;
    if (n >= 1000000) return (n / 1000000).toFixed(1).replace(/\.0$/, "") + "m";
    if (n >= 10000) return (n / 1000).toFixed(1).replace(/\.0$/, "") + "k";
    return n.toLocaleString("en-US");
  }

  function toast(message) {
    var wrap = $("#toasts");
    if (!wrap) {
      wrap = document.createElement("div");
      wrap.id = "toasts";
      wrap.className = "toast-wrap";
      wrap.setAttribute("aria-live", "polite");
      document.body.appendChild(wrap);
    }
    var item = document.createElement("div");
    item.className = "toast";
    item.textContent = message;
    wrap.appendChild(item);
    setTimeout(function () { item.remove(); }, 2600);
  }

  function lockScroll() { document.body.classList.add("no-scroll"); }
  function unlockScroll() {
    if (!document.querySelector(".overlay:not([hidden]), .story-viewer:not([hidden])")) {
      document.body.classList.remove("no-scroll");
    }
  }

  function openOverlay(el) {
    if (!el) return;
    el.hidden = false;
    lockScroll();
  }

  function closeOverlay(el) {
    if (!el) return;
    el.hidden = true;
    unlockScroll();
  }

  function applyMe() {
    var me = currentUser();
    $all("[data-me='avatar']").forEach(function (img) {
      img.src = me.avatar;
      img.alt = me.name;
    });
    $all("[data-me='name']").forEach(function (el) { el.textContent = me.name; });
    $all("[data-me='username']").forEach(function (el) { el.textContent = me.username; });
  }

  function markLoaded(img) {
    function done() { img.classList.add("is-loaded"); }
    if (img.complete && img.naturalWidth) done();
    else img.addEventListener("load", done, { once: true });
  }

  function likedSet() {
    if (apiMode()) return (window.SOCIAL_BOOT.likes || []).map(String);
    return readStore("social_likes", []);
  }
  function savedItems() {
    if (apiMode()) return window.SOCIAL_BOOT.saves || [];
    return readStore("social_saves", []);
  }
  function followList() {
    if (apiMode()) return window.SOCIAL_BOOT.follows || [];
    return readStore("social_follows", []);
  }

  function paintLike(root) {
    var on = likedSet().indexOf(root.dataset.id) !== -1;
    var btn = $(".like-btn", root);
    if (!btn) return;
    btn.classList.toggle("is-liked", on);
    btn.setAttribute("aria-pressed", on ? "true" : "false");
    var icon = $("i", btn);
    if (icon) icon.className = on ? "bi bi-heart-fill" : "bi bi-heart";
    var count = $(".js-like-count", root);
    if (!count) return;
    var total = Number(count.dataset.base || 0) + (on ? 1 : 0);
    count.textContent = formatCount(total);
  }

  function paintSave(root) {
    var on = savedItems().some(function (item) { return item.id === root.dataset.id; });
    var btn = $(".save-btn", root);
    if (!btn) return;
    btn.classList.toggle("is-saved", on);
    btn.setAttribute("aria-pressed", on ? "true" : "false");
    var icon = $("i", btn);
    if (icon) icon.className = on ? "bi bi-bookmark-fill" : "bi bi-bookmark";
  }

  function paintFollow(btn) {
    var on = followList().indexOf(btn.dataset.user) !== -1;
    btn.classList.toggle("is-following", on);
    btn.setAttribute("aria-pressed", on ? "true" : "false");
    btn.textContent = on ? "Following" : "Follow";
    if (btn.classList.contains("button") && !btn.classList.contains("button-light")) {
      btn.classList.toggle("button-primary", !on);
      btn.classList.toggle("button-muted", on);
    }
  }

  function paint(root) {
    var nodes = [];
    if (root && root.dataset && root.dataset.id) nodes.push(root);
    $all("[data-id]", root || document).forEach(function (node) { nodes.push(node); });
    nodes.forEach(function (node) {
      if ($(".like-btn", node)) paintLike(node);
      if ($(".save-btn", node)) paintSave(node);
    });
    $all(".btn-follow", root || document).forEach(paintFollow);
  }

  function toggleLike(root, force) {
    if (!root || !root.dataset.id) return false;
    var list = likedSet();
    var has = list.indexOf(String(root.dataset.id)) !== -1;
    var next = typeof force === "boolean" ? force : !has;
    var updated = list.filter(function (id) { return id !== String(root.dataset.id); });
    if (next) updated.push(String(root.dataset.id));
    if (apiMode()) {
      window.SOCIAL_BOOT.likes = updated;
      paintLike(root);
      api("like", { post_id: root.dataset.id, on: next ? "1" : "0" }, function (res) {
        if (!res.ok) {
          window.SOCIAL_BOOT.likes = list;
          paintLike(root);
          toast(res.error || "Could not update like");
          return;
        }
        if (typeof res.base !== "undefined") {
          var count = $(".js-like-count", root);
          if (count) count.dataset.base = String(res.base);
          paintLike(root);
        }
        var likeStat = $("#statLikes");
        var profileName = $("#profileUsername");
        if (likeStat && profileName && root.dataset.user === profileName.textContent.trim() && next !== has) {
          var total = parseInt(String(likeStat.textContent).replace(/,/g, ""), 10);
          if (String(total) === String(likeStat.textContent).replace(/,/g, "")) {
            likeStat.textContent = String(Math.max(0, total + (next ? 1 : -1)));
          }
        }
      });
      return next;
    }
    writeStore("social_likes", updated);
    paintLike(root);
    return next;
  }

  function toggleSave(root) {
    var list = savedItems().slice();
    var index = -1;
    list.forEach(function (item, i) { if (String(item.id) === String(root.dataset.id)) index = i; });
    var nextOn = index < 0;
    if (index >= 0) {
      list.splice(index, 1);
      toast("Removed from saved");
    } else {
      var media = $("img, video", root);
      list.unshift({
        id: String(root.dataset.id),
        src: root.dataset.src || (media ? (media.getAttribute("poster") || media.getAttribute("src")) : ""),
        user: root.dataset.user || "",
        caption: root.dataset.caption || ""
      });
      toast("Saved");
    }
    if (apiMode()) {
      window.SOCIAL_BOOT.saves = list;
      paintSave(root);
      api("save", { post_id: root.dataset.id, on: nextOn ? "1" : "0" }, function (res) {
        if (!res.ok) toast(res.error || "Could not update saved posts");
      });
      return;
    }
    writeStore("social_saves", list);
    paintSave(root);
  }

  function toggleFollow(btn) {
    var user = btn.dataset.user;
    if (!user) return;
    if (isSuspended(user)) {
      toast("This account is paused");
      return;
    }
    var list = followList();
    var has = list.indexOf(user) !== -1;
    if (apiMode()) {
      api("follow", { username: user, on: has ? "0" : "1" }, function (res) {
        if (!res.ok) {
          toast(res.error || "Could not update follow");
          return;
        }
        var updated = followList().filter(function (name) { return name !== user; });
        if (res.state === "following") updated.push(user);
        window.SOCIAL_BOOT.follows = updated;
        paint();
        toast(res.message || "Updated");
      });
      return;
    }
    var updated = list.filter(function (name) { return name !== user; });
    if (!has) updated.push(user);
    writeStore("social_follows", updated);
    paint();
    toast(has ? "Unfollowed @" + user : "Following @" + user);
  }

  function burst(media) {
    var heart = document.createElement("i");
    heart.className = "bi bi-heart-fill burst-heart";
    media.appendChild(heart);
    setTimeout(function () { heart.remove(); }, 700);
  }

  function extraComments() { return readStore("social_comments", {}); }

  function commentsFor(id) {
    if (apiMode()) {
      var map = window.SOCIAL_BOOT.comments || {};
      return (map[String(id)] || []).slice();
    }
    var removed = controlState().removedComments;
    var base = (COMMENTS[id] || []).slice();
    var extra = extraComments()[id] || [];
    return base.concat(extra).filter(function (item) {
      return removed.indexOf(id + "::" + item.user + "::" + item.text) === -1;
    });
  }

  function setReply(parentId, username) {
    var bar = $("#commentReply");
    var input = $("#commentInput");
    var form = $("#commentForm");
    if (!bar || !input || !form) return;
    if (!parentId) {
      bar.hidden = true;
      delete form.dataset.parent;
      input.placeholder = "Add a comment...";
      return;
    }
    form.dataset.parent = String(parentId);
    $("#commentReplyName").textContent = "@" + username;
    bar.hidden = false;
    input.placeholder = "Reply to @" + username + "...";
    input.focus();
  }

  function commentRow(item, reply) {
    var row = document.createElement("div");
    row.className = "comment-item" + (reply ? " is-reply" : "");
    var person = directoryUser(item.user);
    var img = document.createElement("img");
    img.className = "avatar-sm";
    img.alt = "";
    img.src = item.avatar || (person ? person.avatar : "assets/images/avatar-default.svg");
    var body = document.createElement("div");
    var p = document.createElement("p");
    var strong = document.createElement("strong");
    strong.textContent = item.user + " ";
    p.appendChild(strong);
    p.appendChild(document.createTextNode(item.text));
    var meta = document.createElement("div");
    meta.className = "comment-meta";
    var time = document.createElement("time");
    time.textContent = item.time || "Just now";
    var button = document.createElement("button");
    button.type = "button";
    button.className = "comment-reply-btn";
    button.textContent = "Reply";
    button.addEventListener("click", function () {
      setReply(item.id || item.parent, item.user);
    });
    meta.appendChild(time);
    meta.appendChild(button);
    body.appendChild(p);
    body.appendChild(meta);
    row.appendChild(img);
    row.appendChild(body);
    return row;
  }

  function renderCommentList(id) {
    var list = $("#commentList");
    list.innerHTML = "";
    var items = commentsFor(id);
    if (!items.length) {
      var empty = document.createElement("p");
      empty.className = "muted";
      empty.textContent = "No comments yet. Start the conversation.";
      list.appendChild(empty);
      return;
    }
    var byId = {};
    items.forEach(function (item) { if (item.id) byId[item.id] = item; });
    var roots = [];
    var replies = {};
    items.forEach(function (item) {
      var parent = item.parent && byId[item.parent] ? item.parent : 0;
      if (!parent) roots.push(item);
      else (replies[parent] = replies[parent] || []).push(item);
    });
    roots.forEach(function (item) {
      list.appendChild(commentRow(item, false));
      (replies[item.id] || []).forEach(function (reply) {
        list.appendChild(commentRow(reply, true));
      });
    });
  }

  function openComments(root) {
    if (!root) return;
    var modal = $("#commentModal");
    modal.dataset.postId = root.dataset.id || "";
    var media = $("#commentMedia");
    media.innerHTML = "";
    var slides = [];
    if (root.dataset.slides) {
      try { slides = JSON.parse(root.dataset.slides); } catch (err) { slides = []; }
    }
    if (slides.length) {
      media.dataset.slide = "0";
      slides.forEach(function (slide, index) {
        var pane = document.createElement("div");
        pane.className = "carousel-slide";
        pane.hidden = index !== 0;
        if (slide.type === "video") {
          var clip = document.createElement("video");
          clip.src = slide.src || "";
          clip.controls = true;
          clip.playsInline = true;
          if (slide.poster) clip.poster = slide.poster;
          pane.appendChild(clip);
        } else {
          var photo = document.createElement("img");
          photo.src = slide.src || "";
          photo.alt = "";
          pane.appendChild(photo);
        }
        media.appendChild(pane);
      });
      if (slides.length > 1) {
        var prev = document.createElement("button");
        prev.type = "button";
        prev.className = "carousel-btn prev";
        prev.hidden = true;
        prev.setAttribute("aria-label", "Previous");
        prev.innerHTML = '<i class="bi bi-chevron-left"></i>';
        var next = document.createElement("button");
        next.type = "button";
        next.className = "carousel-btn next";
        next.setAttribute("aria-label", "Next");
        next.innerHTML = '<i class="bi bi-chevron-right"></i>';
        var dots = document.createElement("div");
        dots.className = "carousel-dots";
        slides.forEach(function (_, index) {
          var dot = document.createElement("button");
          dot.type = "button";
          dot.className = "carousel-dot" + (index === 0 ? " is-on" : "");
          dot.setAttribute("aria-label", "Item " + (index + 1));
          dots.appendChild(dot);
        });
        media.appendChild(prev);
        media.appendChild(next);
        media.appendChild(dots);
      }
    } else {
      var source = $("video, img:not(.avatar):not(.avatar-sm):not(.avatar-lg):not(.nav-avatar)", root);
      if (root.dataset.type === "video" || (source && source.tagName === "VIDEO")) {
        var video = document.createElement("video");
        var src = root.dataset.video || (source && source.tagName === "VIDEO" ? source.currentSrc || source.src : "");
        video.src = String(src || "").replace(/#.*$/, "");
        var poster = source && source.tagName === "VIDEO" ? source.getAttribute("poster") || "" : "";
        if (poster) video.poster = poster;
        video.controls = true;
        video.playsInline = true;
        media.appendChild(video);
      } else if (source) {
        var img = document.createElement("img");
        img.src = source.src;
        img.alt = "";
        media.appendChild(img);
      }
    }
    var person = directoryUser(root.dataset.user || "");
    $("#commentAvatar").src = root.dataset.avatar || (person ? person.avatar : "");
    $("#commentUser").textContent = root.dataset.user || "";
    var caption = root.dataset.caption || "";
    var captionNode = $(".caption-text", root);
    if (!caption && captionNode) caption = captionNode.textContent;
    $("#commentCaption").textContent = caption;
    $("#commentInput").value = "";
    $("#commentSend").disabled = true;
    setReply(0);
    openOverlay(modal);
    if (!window.matchMedia("(max-width: 932px)").matches) $("#commentInput").focus();
    if (apiMode()) {
      api("comments", { post_id: root.dataset.id }, function (res) {
        if (!res.ok) return;
        window.SOCIAL_BOOT.comments = window.SOCIAL_BOOT.comments || {};
        window.SOCIAL_BOOT.comments[String(root.dataset.id)] = res.comments || [];
        if ($("#commentModal").dataset.postId === String(root.dataset.id)) renderCommentList(root.dataset.id);
      });
    } else {
      renderCommentList(root.dataset.id);
    }
  }

  function openShare(root) {
    var modal = $("#shareModal");
    var id = root && root.dataset.id ? root.dataset.id : "post";
    $("#shareLink").value = location.origin + location.pathname.replace(/[^/]*$/, "") + "post.php?id=" + id;
    var list = $("#shareList");
    list.innerHTML = "";
    DIRECTORY.slice(1, 7).forEach(function (user) {
      var row = document.createElement("div");
      row.className = "person-row";
      var img = document.createElement("img");
      img.className = "avatar-sm";
      img.src = user.avatar;
      img.alt = "";
      var text = document.createElement("div");
      var strong = document.createElement("strong");
      strong.textContent = user.username;
      var sub = document.createElement("span");
      sub.className = "sub";
      sub.textContent = user.name;
      text.appendChild(strong);
      text.appendChild(sub);
      var button = document.createElement("button");
      button.type = "button";
      button.className = "text-button";
      button.textContent = "Send";
      button.addEventListener("click", function () {
        if (apiMode()) {
          api("share", { post_id: id, username: user.username }, function (res) {
            if (!res.ok) {
              toast(res.error || "Could not send");
              return;
            }
            button.textContent = "Sent";
            button.disabled = true;
            toast("Sent to @" + user.username);
          });
          return;
        }
        button.textContent = "Sent";
        button.disabled = true;
        toast("Sent to @" + user.username);
      });
      row.appendChild(img);
      row.appendChild(text);
      row.appendChild(button);
      list.appendChild(row);
    });
    openOverlay(modal);
  }

  function showPeople(title, people, emptyText) {
    $("#peopleTitle").textContent = title;
    var list = $("#peopleList");
    list.innerHTML = "";
    var me = currentUser().username;
    if (!people.length) {
      var empty = document.createElement("p");
      empty.className = "empty-state";
      empty.textContent = emptyText || "No accounts yet.";
      list.appendChild(empty);
      openOverlay($("#peopleModal"));
      return;
    }
    people.forEach(function (user) {
      var row = document.createElement("div");
      row.className = "person-row";
      var link = document.createElement("a");
      link.href = "profile.php?u=" + encodeURIComponent(user.username);
      var img = document.createElement("img");
      img.className = "avatar-sm";
      img.src = user.avatar;
      img.alt = "";
      link.appendChild(img);
      var text = document.createElement("div");
      var strong = document.createElement("a");
      strong.href = user.post ? ("post.php?id=" + user.post) : link.href;
      strong.textContent = user.username;
      var sub = document.createElement("span");
      sub.className = "sub";
      sub.textContent = user.name;
      text.appendChild(strong);
      text.appendChild(sub);
      row.appendChild(link);
      row.appendChild(text);
      if (user.username !== me) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "text-button btn-follow";
        button.dataset.user = user.username;
        row.appendChild(button);
      }
      list.appendChild(row);
    });
    paint($("#peopleModal"));
    openOverlay($("#peopleModal"));
  }

  function openPeople(title) {
    var me = currentUser().username;
    var people = DIRECTORY.filter(function (user) { return user.username !== me; });
    var emptyText = "No accounts yet.";
    if (apiMode() && window.SOCIAL_BOOT.profileLists) {
      var key = title === "Followers" ? "followers" : (title === "Likes" ? "likes" : "following");
      people = window.SOCIAL_BOOT.profileLists[key] || [];
      if (title === "Likes" && window.SOCIAL_BOOT.profileLists.likesHidden) {
        emptyText = "Likes are hidden on this private account.";
      } else if (title === "Likes") {
        emptyText = "No likes yet.";
      }
    }
    showPeople(title, people, emptyText);
  }

  function openPostLikes(postId) {
    if (!postId) return;
    if (!apiMode()) {
      showPeople("Likes", [], "No likes yet.");
      return;
    }
    api("post_likes", { post_id: postId }, function (res) {
      if (!res.ok) {
        toast(res.error || "Could not load likes");
        return;
      }
      showPeople("Likes", res.people || [], "No likes yet.");
    });
  }

  function openAbout(key) {
    var copy = ABOUT[key] || ABOUT.about;
    $("#aboutTitle").textContent = key.charAt(0).toUpperCase() + key.slice(1);
    var body = $("#aboutBody");
    body.innerHTML = "";
    copy.forEach(function (paragraph) {
      var p = document.createElement("p");
      p.textContent = paragraph;
      body.appendChild(p);
    });
    openOverlay($("#aboutModal"));
  }

  function openSaved() {
    var list = savedItems();
    var grid = $("#savedGrid");
    var empty = $("#savedEmpty");
    grid.innerHTML = "";
    empty.hidden = list.length > 0;
    grid.hidden = list.length === 0;
    list.forEach(function (item) {
      if (!item.src) return;
      var img = document.createElement("img");
      img.src = item.src;
      img.alt = item.caption || "Saved post";
      grid.appendChild(img);
    });
    openOverlay($("#savedModal"));
  }

  function closeSearch() {
    var drawer = $("#searchDrawer");
    var back = $("#drawerBack");
    if (drawer) drawer.hidden = true;
    if (back) back.hidden = true;
  }

  function renderSearch(query) {
    var q = query.trim().toLowerCase();
    var people = $("#searchPeople");
    var recentWrap = $("#recentWrap");
    var recentList = $("#recentList");
    people.innerHTML = "";
    var recent = readStore("social_recent", []);
    recentList.innerHTML = "";
    recentWrap.hidden = q.length > 0 || recent.length === 0;
    if (!q) {
      recent.forEach(function (term) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "result-row";
        button.innerHTML = '<span class="nav-icon"><i class="bi bi-clock"></i></span>';
        var label = document.createElement("strong");
        label.textContent = term;
        button.appendChild(label);
        button.addEventListener("click", function () {
          $("#searchInput").value = term;
          renderSearch(term);
        });
        recentList.appendChild(button);
      });
    }
    var matches = DIRECTORY.filter(function (user) {
      if (!q) return user.username !== currentUser().username;
      return user.username.indexOf(q) !== -1 || user.name.toLowerCase().indexOf(q) !== -1;
    }).slice(0, 8);
    if (!matches.length) {
      var empty = document.createElement("p");
      empty.className = "empty-state";
      empty.textContent = "No accounts match that search.";
      people.appendChild(empty);
      return;
    }
    matches.forEach(function (user) {
      var link = document.createElement("a");
      link.className = "result-row";
      link.href = "profile.php?u=" + encodeURIComponent(user.username);
      link.addEventListener("click", function () {
        if (q) {
          var saved = readStore("social_recent", []).filter(function (term) { return term !== q; });
          saved.unshift(q);
          writeStore("social_recent", saved.slice(0, 5));
        }
      });
      var img = document.createElement("img");
      img.className = "avatar";
      img.src = user.avatar;
      img.alt = "";
      var text = document.createElement("span");
      var strong = document.createElement("strong");
      strong.textContent = user.username;
      var sub = document.createElement("span");
      sub.textContent = user.name;
      text.appendChild(strong);
      text.appendChild(sub);
      link.appendChild(img);
      link.appendChild(text);
      people.appendChild(link);
    });
  }

  function openSearch() {
    var drawer = $("#searchDrawer");
    var back = $("#drawerBack");
    if (!drawer) return;
    drawer.hidden = false;
    back.hidden = false;
    renderSearch($("#searchInput").value || "");
    $("#searchInput").focus();
  }

  function resetCreate() {
    createStep = 1;
    createFiles.forEach(function (item) { if (item.url) URL.revokeObjectURL(item.url); });
    createFiles = [];
    createIndex = 0;
    var input = $("#createFile");
    if (input) input.value = "";
    ["createCaption", "createTags", "createLocation"].forEach(function (id) {
      var field = document.getElementById(id);
      if (field) field.value = "";
    });
    var tags = $("#tagPreview");
    if (tags) tags.innerHTML = "";
    var count = $("#charCount");
    if (count) count.textContent = "0/2,200";
    paintCreateStep();
  }

  function paintCreateStep() {
    var next = $("#createNext");
    var back = $("#createBack");
    $("#createStageDrop").hidden = createStep !== 1;
    $("#createStagePreview").hidden = createStep !== 2;
    $("#createStageDetails").hidden = createStep !== 3;
    back.hidden = createStep === 1;
    next.hidden = false;
    next.disabled = false;
    if (createStep === 1) {
      next.innerHTML = '<i class="bi bi-x-lg"></i>';
      next.setAttribute("aria-label", "Close");
      $("#createTitle").textContent = "Create new post";
    } else if (createStep === 2) {
      next.textContent = "Next";
      next.setAttribute("aria-label", "Next");
      $("#createTitle").textContent = "Preview";
    } else {
      next.textContent = "Share";
      next.setAttribute("aria-label", "Share post");
      $("#createTitle").textContent = "Share post";
    }
  }

  function previewNode(item, controls) {
    if (item.file.type.indexOf("video") === 0) {
      var video = document.createElement("video");
      video.src = item.url;
      video.muted = true;
      video.playsInline = true;
      video.controls = !!controls;
      return video;
    }
    var img = document.createElement("img");
    img.src = item.url;
    img.alt = "Selected media preview";
    return img;
  }

  function paintCreateMedia() {
    ["createPreview", "createPreviewSide"].forEach(function (id) {
      var target = document.getElementById(id);
      if (!target) return;
      target.innerHTML = "";
      var item = createFiles[createIndex];
      if (!item) return;
      target.appendChild(previewNode(item, true));
      if (id !== "createPreview") return;
      var strip = document.createElement("div");
      strip.className = "create-strip";
      createFiles.forEach(function (entry, index) {
        var thumb = document.createElement("button");
        thumb.type = "button";
        thumb.className = "create-thumb" + (index === createIndex ? " is-on" : "");
        thumb.appendChild(previewNode(entry, false));
        var remove = document.createElement("span");
        remove.className = "create-remove";
        remove.setAttribute("aria-label", "Remove");
        remove.textContent = "×";
        remove.addEventListener("click", function (event) {
          event.stopPropagation();
          URL.revokeObjectURL(entry.url);
          createFiles.splice(index, 1);
          if (!createFiles.length) {
            createStep = 1;
            paintCreateStep();
            return;
          }
          createIndex = Math.min(createIndex, createFiles.length - 1);
          paintCreateMedia();
        });
        thumb.addEventListener("click", function () {
          createIndex = index;
          paintCreateMedia();
        });
        thumb.appendChild(remove);
        strip.appendChild(thumb);
      });
      if (createFiles.length < MAX_POST_FILES) {
        var more = document.createElement("button");
        more.type = "button";
        more.className = "create-add";
        more.setAttribute("aria-label", "Add more");
        more.innerHTML = '<i class="bi bi-plus-lg"></i>';
        more.addEventListener("click", function () {
          var picker = $("#createFile");
          if (picker) picker.click();
        });
        strip.appendChild(more);
      }
      target.appendChild(strip);
    });
  }

  function addCreateFiles(list) {
    var skipped = false;
    Array.prototype.forEach.call(list || [], function (file) {
      if (!file) return;
      if (createFiles.length >= MAX_POST_FILES) {
        skipped = true;
        return;
      }
      if (file.type.indexOf("image") !== 0 && file.type.indexOf("video") !== 0) {
        toast("Choose photos or videos");
        return;
      }
      createFiles.push({ file: file, url: URL.createObjectURL(file) });
    });
    if (skipped) toast("You can add up to 10 photos and videos");
    if (!createFiles.length) return;
    createIndex = Math.min(createIndex, createFiles.length - 1);
    paintCreateMedia();
    if (createStep === 1) {
      createStep = 2;
      paintCreateStep();
    }
  }

  function publishPost() {
    if (!createFiles.length) return;
    if (apiMode()) {
      api("create_post", {
        files: createFiles.map(function (item) { return item.file; }),
        caption: $("#createCaption").value.trim(),
        tags: $("#createTags").value.trim(),
        location: $("#createLocation").value.trim()
      }, function (res) {
        if (!res.ok) {
          toast(res.error || "Could not share");
          return;
        }
        if (window.SocialFeed && res.post) window.SocialFeed.prepend(res.post);
        closeOverlay($("#createModal"));
        resetCreate();
        toast("Shared to your feed");
      });
      return;
    }
    var me = currentUser();
    var caption = $("#createCaption").value.trim();
    var tags = $("#createTags").value.trim();
    var location = $("#createLocation").value.trim();
    var tagText = tags.split(/[\s,]+/).filter(Boolean).map(function (tag) {
      return tag.charAt(0) === "#" ? tag : "#" + tag;
    }).join(" ");
    var post = {
      id: "local-" + Date.now(),
      user: me.username,
      name: me.name,
      avatar: me.avatar,
      location: location,
      caption: [caption, tagText].filter(Boolean).join(" "),
      type: createFiles[0].file.type.indexOf("video") === 0 ? "video" : "image",
      src: createFiles[0].url,
      time: "Just now"
    };
    function finish(saved) {
      if (window.SocialFeed) window.SocialFeed.prepend(post);
      closeOverlay($("#createModal"));
      resetCreate();
      if (post.type === "video") {
        toast("Shared. Video posts in this demo stay until you refresh.");
      } else if (saved) {
        toast("Shared to your feed");
      } else {
        toast("Shared on this page. This image is too large to keep after refresh.");
      }
    }
    if (post.type === "image") {
      var reader = new FileReader();
      reader.onload = function () {
        post.src = String(reader.result || "");
        var posts = readStore("social_posts", []);
        var saved = writeStore("social_posts", [post].concat(posts).slice(0, 8));
        finish(saved);
      };
      reader.onerror = function () { finish(false); };
      reader.readAsDataURL(createFiles[0].file);
    } else {
      finish(false);
    }
  }

  function positionMenu(menu, button) {
    var rect = button.getBoundingClientRect();
    menu.hidden = false;
    var width = menu.offsetWidth;
    var left = Math.min(rect.left, window.innerWidth - width - 12);
    var top = rect.bottom + 6;
    if (top + menu.offsetHeight > window.innerHeight) top = rect.top - menu.offsetHeight - 6;
    menu.style.left = Math.max(8, left) + "px";
    menu.style.top = Math.max(8, top) + "px";
  }

  function openContext(button) {
    var root = button.closest("[data-id]");
    var menu = $("#contextMenu");
    menu.dataset.id = root ? root.dataset.id : "";
    var del = $("#contextDelete");
    if (del) del.hidden = !(root && root.dataset.owner === "1");
    positionMenu(menu, button);
  }

  function bindMedia(scope) {
    $all("video", scope || document).forEach(function (video) {
      if (video.dataset.bound) return;
      video.dataset.bound = "1";
      var frame = video.parentElement;
      video.addEventListener("loadeddata", function () { video.classList.add("is-loaded"); });
      if (video.dataset.preview === "1") {
        video.addEventListener("loadedmetadata", function () {
          if (video.currentTime < 0.1) {
            try { video.currentTime = 0.1; } catch (err) { /* some browsers block the seek */ }
          }
        });
      }
      video.addEventListener("play", function () {
        var toggle = frame && $(".play-toggle", frame);
        if (toggle) toggle.hidden = true;
      });
      video.addEventListener("pause", function () {
        var toggle = frame && $(".play-toggle", frame);
        if (toggle) toggle.hidden = false;
      });
    });
  }

  function inject() {
    var root = document.createElement("div");
    root.innerHTML = [
      '<div id="drawerBack" class="drawer-back" hidden></div>',
      '<aside id="searchDrawer" class="search-drawer" hidden aria-label="Search">',
      '<div style="display:flex;align-items:center;gap:8px">',
      '<button type="button" class="icon-button" id="closeSearch" aria-label="Close search"><i class="bi bi-arrow-left"></i></button>',
      '<h2>Search</h2></div>',
      '<div class="drawer-search"><i class="bi bi-search"></i><input id="searchInput" type="search" placeholder="Search" aria-label="Search accounts"></div>',
      '<div class="search-block" id="recentWrap" hidden><h3>Recent <button type="button" class="text-button" id="clearRecent">Clear all</button></h3><div id="recentList"></div></div>',
      '<div class="search-block"><h3>Accounts</h3><div id="searchPeople"></div></div>',
      '</aside>',
      '<div class="overlay" id="createModal" hidden><div class="dialog compose" role="dialog" aria-modal="true" aria-labelledby="createTitle">',
      '<header class="dialog-head"><button type="button" class="icon-button" id="createBack" hidden aria-label="Back"><i class="bi bi-arrow-left"></i></button><h2 id="createTitle">Create new post</h2><button type="button" class="head-action" id="createNext" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>',
      '<div class="dialog-body">',
      '<div id="createStageDrop" class="dropzone create-stage"><i class="bi bi-images"></i><p>Drag photos or videos here</p><button type="button" class="button button-primary" id="createPick">Select from computer</button><input id="createFile" type="file" accept="image/*,video/*" multiple hidden></div>',
      '<div id="createStagePreview" class="create-stage" hidden><div id="createPreview"></div></div>',
      '<div id="createStageDetails" class="split create-stage" hidden><div class="split-media" id="createPreviewSide"></div><form class="compose-form" id="createForm">',
      '<div class="compose-user"><img class="avatar-sm" data-me="avatar" src="assets/images/avatar-default.svg" alt=""><strong data-me="username"></strong></div>',
      '<textarea id="createCaption" maxlength="2200" placeholder="Write a caption..." aria-label="Caption"></textarea>',
      '<div class="char-count" id="charCount">0/2,200</div>',
      '<label class="field-icon"><i class="bi bi-hash"></i><input id="createTags" type="text" placeholder="Add hashtags" aria-label="Hashtags"></label>',
      '<div class="tag-preview" id="tagPreview"></div>',
      '<label class="field-icon"><i class="bi bi-geo-alt"></i><input id="createLocation" type="text" placeholder="Add location" aria-label="Location"></label>',
      '</form></div></div></div></div>',
      '<div class="overlay" id="commentModal" hidden><div class="dialog wide" role="dialog" aria-modal="true" aria-labelledby="commentUser">',
      '<div class="split"><div class="split-media" id="commentMedia"></div><div class="split-side">',
      '<div class="side-head-bar"><div class="compose-user"><img class="avatar-sm" id="commentAvatar" alt=""><strong id="commentUser"></strong></div><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></div>',
      '<div class="comment-list" id="commentList"></div>',
      '<p id="commentCaption" class="muted" style="padding:0 16px 8px"></p>',
      '<form class="comment-form" id="commentForm"><p id="commentReply" class="comment-replying" hidden><span>Replying to <strong id="commentReplyName"></strong></span><button type="button" id="commentReplyCancel">Cancel</button></p><input id="commentInput" maxlength="500" placeholder="Add a comment..." aria-label="Add a comment"><button id="commentSend" class="send" type="submit" disabled>Post</button></form>',
      '</div></div></div></div>',
      '<div class="overlay" id="shareModal" hidden><div class="dialog" role="dialog" aria-modal="true" aria-labelledby="shareTitle">',
      '<header class="dialog-head"><span></span><h2 id="shareTitle">Share</h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>',
      '<div class="copy-row"><input id="shareLink" readonly aria-label="Post link"><button type="button" class="button button-primary" id="copyLink">Copy</button></div>',
      '<div class="plain-list" id="shareList"></div></div></div>',
      '<div class="overlay" id="peopleModal" hidden><div class="dialog" role="dialog" aria-modal="true" aria-labelledby="peopleTitle">',
      '<header class="dialog-head"><span></span><h2 id="peopleTitle">Followers</h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>',
      '<div class="plain-list" id="peopleList"></div></div></div>',
      '<div class="overlay" id="savedModal" hidden><div class="dialog" role="dialog" aria-modal="true" aria-labelledby="savedTitle">',
      '<header class="dialog-head"><span></span><h2 id="savedTitle">Saved</h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>',
      '<div class="dialog-body"><p id="savedEmpty" class="empty-state">Posts you save will show up here.</p><div id="savedGrid" class="saved-grid"></div></div></div></div>',
      '<div class="overlay" id="aboutModal" hidden><div class="dialog storyless" role="dialog" aria-modal="true" aria-labelledby="aboutTitle">',
      '<header class="dialog-head"><span></span><h2 id="aboutTitle">About</h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>',
      '<div class="about-copy" id="aboutBody"></div></div></div>',
      '<div id="contextMenu" class="context-menu" hidden>',
      '<button type="button" data-action="copy">Copy link</button>',
      '<button type="button" data-action="share">Share</button>',
      '<button type="button" data-action="unfollow">Unfollow</button>',
      '<button type="button" data-action="delete" id="contextDelete" hidden>Delete</button>',
      '<button type="button" data-action="cancel">Cancel</button></div>'
    ].join("");
    document.body.appendChild(root);
  }

  function initNav() {
    var page = document.body.dataset.page || "";
    $all("[data-nav]").forEach(function (el) {
      var on = el.dataset.nav === page;
      el.classList.toggle("is-active", on);
      if (on && el.tagName === "A") el.setAttribute("aria-current", "page");
    });
    var pref = readStore("social_nav", null);
    if (typeof pref === "string") {
      if (window.innerWidth >= 1160 && pref === "collapsed") document.body.classList.add("sidebar-collapsed");
      if (window.innerWidth < 1160 && pref === "open") document.body.classList.add("sidebar-open");
    }
    var collapse = $("#collapseNav");
    if (collapse) {
      collapse.addEventListener("click", function () {
        if (window.innerWidth >= 1160) {
          document.body.classList.toggle("sidebar-collapsed");
          writeStore("social_nav", document.body.classList.contains("sidebar-collapsed") ? "collapsed" : "open");
        } else {
          document.body.classList.toggle("sidebar-open");
          writeStore("social_nav", document.body.classList.contains("sidebar-open") ? "open" : "collapsed");
        }
      });
    }
    var more = $("#moreButton");
    var menu = $("#moreMenu");
    if (more && menu) {
      more.addEventListener("click", function (event) {
        event.stopPropagation();
        menu.hidden = !menu.hidden;
        more.setAttribute("aria-expanded", menu.hidden ? "false" : "true");
      });
    }
  }

  function initCreate() {
    var drop = $("#createStageDrop");
    var input = $("#createFile");
    $("#createPick").addEventListener("click", function () { input.click(); });
    input.addEventListener("change", function () {
      addCreateFiles(input.files);
      input.value = "";
    });
    ["dragenter", "dragover"].forEach(function (name) {
      drop.addEventListener(name, function (event) {
        event.preventDefault();
        drop.classList.add("is-over");
      });
    });
    ["dragleave", "drop"].forEach(function (name) {
      drop.addEventListener(name, function (event) {
        event.preventDefault();
        drop.classList.remove("is-over");
      });
    });
    drop.addEventListener("drop", function (event) {
      addCreateFiles(event.dataTransfer.files);
    });
    $("#createBack").addEventListener("click", function () {
      createStep = Math.max(1, createStep - 1);
      paintCreateStep();
    });
    $("#createNext").addEventListener("click", function () {
      if (createStep === 1) {
        closeOverlay($("#createModal"));
        resetCreate();
      } else if (createStep === 2) {
        createStep = 3;
        paintCreateMedia();
        paintCreateStep();
      } else {
        publishPost();
      }
    });
    $("#createCaption").addEventListener("input", function () {
      $("#charCount").textContent = $("#createCaption").value.length.toLocaleString("en-US") + "/2,200";
    });
    $("#createTags").addEventListener("input", function () {
      var box = $("#tagPreview");
      box.innerHTML = "";
      $("#createTags").value.split(/[\s,]+/).filter(Boolean).forEach(function (tag) {
        var chip = document.createElement("span");
        chip.textContent = tag.charAt(0) === "#" ? tag : "#" + tag;
        box.appendChild(chip);
      });
    });
    $("#createForm").addEventListener("submit", function (event) {
      event.preventDefault();
      publishPost();
    });
  }

  function initComments() {
    var input = $("#commentInput");
    var send = $("#commentSend");
    input.addEventListener("input", function () { send.disabled = input.value.trim().length === 0; });
    var cancelReply = $("#commentReplyCancel");
    if (cancelReply) cancelReply.addEventListener("click", function () { setReply(0); });
    $("#commentForm").addEventListener("submit", function (event) {
      event.preventDefault();
      var text = input.value.trim();
      var id = $("#commentModal").dataset.postId;
      var parent = $("#commentForm").dataset.parent || "";
      if (!text || !id) return;
      if (apiMode()) {
        var fields = { post_id: id, text: text };
        if (parent) fields.parent_id = parent;
        api("comment", fields, function (res) {
          if (!res.ok) {
            toast(res.error || "Could not comment");
            return;
          }
          window.SOCIAL_BOOT.comments = window.SOCIAL_BOOT.comments || {};
          var bucket = window.SOCIAL_BOOT.comments[String(id)] || [];
          bucket.push(res.comment || { user: currentUser().username, text: text, time: "Just now", parent: parent ? Number(parent) : 0 });
          window.SOCIAL_BOOT.comments[String(id)] = bucket;
          input.value = "";
          send.disabled = true;
          setReply(0);
          renderCommentList(id);
          var posted = document.querySelector('[data-id="' + id + '"]');
          if (posted) {
            var postedCount = $(".js-comment-count", posted);
            if (postedCount) postedCount.textContent = String(commentsFor(id).length);
          }
        });
        return;
      }
      var all = extraComments();
      all[id] = all[id] || [];
      all[id].push({ id: "local-" + Date.now(), user: currentUser().username, text: text, time: "Just now", parent: parent ? Number(parent) : 0 });
      writeStore("social_comments", all);
      input.value = "";
      send.disabled = true;
      setReply(0);
      renderCommentList(id);
      var root = document.querySelector('[data-id="' + id + '"]');
      if (root) {
        var count = $(".js-comment-count", root);
        if (count) count.textContent = String(commentsFor(id).length);
        var preview = $(".comment-preview", root);
        if (preview) {
          preview.innerHTML = "";
          var link = document.createElement("a");
          link.href = "profile.php";
          var strong = document.createElement("strong");
          strong.textContent = currentUser().username;
          link.appendChild(strong);
          preview.appendChild(link);
          preview.appendChild(document.createTextNode(" " + text));
        }
      }
    });
  }

  function renderHighlights(person) {
    var row = $("#highlights");
    if (!row) return;
    if (person.suspended) row.hidden = true;
  }

  function bindHighlights() {
    var row = $("#highlights");
    var form = $("#highlightForm");
    var view = $("#highlightView");
    if (!row || row.dataset.bound) return;
    row.dataset.bound = "1";
    row.addEventListener("click", function (event) {
      if (event.target.closest("#addHighlight")) {
        if (form) form.reset();
        var error = $("#highlightError");
        if (error) error.hidden = true;
        openOverlay($("#highlightModal"));
        return;
      }
      var item = event.target.closest("[data-highlight]");
      if (!item || !view) return;
      $("#highlightViewTitle").textContent = item.dataset.title || "";
      $("#highlightViewImage").src = item.dataset.src || "";
      var remove = $("#highlightDelete");
      if (remove) {
        remove.hidden = item.dataset.own !== "1";
        remove.dataset.id = item.dataset.highlight || "";
      }
      openOverlay(view);
    });
    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        var error = $("#highlightError");
        var title = $("#highlightName").value.trim();
        var file = $("#highlightFile").files && $("#highlightFile").files[0];
        if (!title || !file) {
          if (error) {
            error.hidden = false;
            error.textContent = "Add a name and a photo.";
          }
          return;
        }
        if (error) error.hidden = true;
        api("highlight", { title: title, file: file }, function (res) {
          if (!res.ok || !res.highlight) {
            if (error) {
              error.hidden = false;
              error.textContent = (res && res.error) || "Could not add the highlight.";
            }
            return;
          }
          var button = document.createElement("button");
          button.type = "button";
          button.className = "highlight";
          button.dataset.highlight = String(res.highlight.id);
          button.dataset.src = res.highlight.src;
          button.dataset.title = res.highlight.title;
          button.dataset.own = "1";
          var ring = document.createElement("span");
          ring.className = "highlight-ring";
          var img = document.createElement("img");
          img.src = res.highlight.src;
          img.alt = "";
          var name = document.createElement("strong");
          name.textContent = res.highlight.title;
          ring.appendChild(img);
          button.appendChild(ring);
          button.appendChild(name);
          row.appendChild(button);
          closeOverlay($("#highlightModal"));
          toast("Highlight added");
        });
      });
    }
    var remove = $("#highlightDelete");
    if (remove) {
      remove.addEventListener("click", function () {
        var id = remove.dataset.id;
        if (!id) return;
        api("highlight_delete", { id: id }, function (res) {
          if (!res.ok) {
            toast(res.error || "Could not remove it");
            return;
          }
          var item = row.querySelector('[data-highlight="' + id + '"]');
          if (item) item.remove();
          closeOverlay(view);
          toast("Highlight removed");
        });
      });
    }
  }

  function initProfile() {
    if (document.body.dataset.page !== "profile") return;
    var params = new URLSearchParams(window.location.search);
    var me = currentUser();
    var username = params.get("u") || me.username;
    var person = Object.assign({}, directoryUser(username) || {
      username: username,
      name: username,
      avatar: "assets/images/avatar-alex.jpg",
      bio: "This profile is a frontend preview.",
      website: "",
      followers: "120",
      following: "80",
      posts: "12"
    });
    var isOwn = username === me.username;
    if (isOwn) {
      person.name = me.name;
      person.username = me.username;
      person.avatar = me.avatar;
      person.bio = me.bio || person.bio;
      person.website = me.website || person.website;
    }
    $("#profileAvatar").src = person.avatar;
    $("#profileAvatar").alt = person.name;
    $("#profileUsername").textContent = person.username;
    $("#profileName").textContent = person.name;
    $("#profileBio").textContent = person.bio || "";
    var site = $("#profileSite");
    if (person.website) {
      site.hidden = false;
      site.textContent = person.website;
      var href = person.website;
      if (!/^https?:/i.test(href)) href = "https://" + href;
      site.href = href;
      site.target = "_blank";
      site.rel = "noopener";
    } else {
      site.hidden = true;
    }
    $("#statFollowers").textContent = person.followers || "0";
    $("#statFollowing").textContent = person.following || "0";
    if ($("#statLikes")) $("#statLikes").textContent = person.likes || $("#statLikes").textContent || "0";
    var postsGrid = document.querySelector('.tab-panel[data-tab="posts"] .profile-grid');
    if (isOwn && postsGrid && !apiMode()) {
      readStore("social_posts", []).forEach(function (item) {
        if (!item || !item.src) return;
        var tile = document.createElement("a");
        tile.className = "js-preview";
        tile.href = "#";
        tile.dataset.id = item.id;
        tile.dataset.user = person.username;
        tile.dataset.avatar = person.avatar;
        tile.dataset.caption = item.caption || "";
        var photo = document.createElement("img");
        photo.src = item.src;
        photo.alt = "Your post";
        markLoaded(photo);
        var cover = document.createElement("span");
        cover.className = "tile-overlay";
        cover.innerHTML = '<i class="bi bi-heart-fill"></i> 0';
        tile.appendChild(photo);
        tile.appendChild(cover);
        postsGrid.insertBefore(tile, postsGrid.firstChild);
      });
    }
    renderHighlights(person);
    if (apiMode()) bindHighlights();
    $all(".profile-grid .js-preview").forEach(function (item) {
      item.dataset.user = person.username;
      item.dataset.avatar = person.avatar;
    });
    $("#ownActions").hidden = !isOwn;
    $("#otherActions").hidden = isOwn;
    var paused = $("#profilePaused");
    if (!paused) {
      paused = document.createElement("p");
      paused.id = "profilePaused";
      paused.className = "profile-paused";
      paused.textContent = "This account is paused by the studio.";
      $("#profileBio").parentNode.appendChild(paused);
    }
    var suspended = !!person.suspended;
    paused.hidden = !suspended;
    if (suspended) {
      $all(".profile-tabs, .tab-panel").forEach(function (el) { el.hidden = true; });
    }
    var badge = $(".verified", $("#profileUsername"));
    if (person.verified && !badge) {
      var icon = document.createElement("i");
      icon.className = "bi bi-patch-check-fill verified";
      icon.setAttribute("aria-label", "Notable");
      $("#profileUsername").appendChild(document.createTextNode(" "));
      $("#profileUsername").appendChild(icon);
    }
    if (!person.verified && badge) badge.remove();
    var follow = $("#profileFollow");
    if (follow) {
      follow.dataset.user = person.username;
      follow.classList.add("button");
      if (suspended) follow.disabled = true;
    }
    var message = $("#profileMessage");
    if (message) message.href = "messages.php?with=" + encodeURIComponent(person.username);
    if (!isOwn && !apiMode()) {
      $all(".profile-grid").forEach(function (grid) {
        var images = $all("img", grid);
        var sources = images.map(function (img) { return img.getAttribute("src"); });
        var shift = username.length % Math.max(sources.length, 1);
        images.forEach(function (img, index) {
          img.src = sources[(index + shift) % sources.length];
        });
      });
    }
    $all(".profile-tabs button").forEach(function (button) {
      button.addEventListener("click", function () {
        $all(".profile-tabs button").forEach(function (item) { item.classList.remove("is-active"); item.setAttribute("aria-selected", "false"); });
        button.classList.add("is-active");
        button.setAttribute("aria-selected", "true");
        var tab = button.dataset.tab;
        $all(".tab-panel").forEach(function (panel) { panel.hidden = panel.dataset.tab !== tab; });
      });
    });
    var followers = $("#openFollowers");
    var following = $("#openFollowing");
    if (followers) followers.addEventListener("click", function () { openPeople("Followers"); });
    if (following) following.addEventListener("click", function () { openPeople("Following"); });
    var archiveButton = $("#viewArchive");
    var archiveBar = $("#archiveBar");
    var archivePanel = document.querySelector('.tab-panel[data-tab="archive"]');
    function showArchive(open) {
      if (!archiveBar || !archivePanel || suspended) return;
      archiveBar.hidden = !open;
      archivePanel.hidden = !open;
      $all(".profile-tabs").forEach(function (tabs) { tabs.hidden = open; });
      $all(".tab-panel").forEach(function (panel) {
        if (panel === archivePanel) return;
        panel.hidden = open || panel.dataset.tab !== "posts";
      });
      if (!open) {
        $all(".profile-tabs button").forEach(function (item) {
          var on = item.dataset.tab === "posts";
          item.classList.toggle("is-active", on);
          item.setAttribute("aria-selected", on ? "true" : "false");
        });
      }
    }
    if (archiveButton) {
      archiveButton.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        showArchive(true);
      });
    }
    var closeArchive = $("#closeArchive");
    if (closeArchive) closeArchive.addEventListener("click", function () { showArchive(false); });
    if (site && !apiMode()) {
      site.addEventListener("click", function (event) {
        event.preventDefault();
        toast(site.href || "");
      });
    }
  }

  function showSettings(id) {
    $all(".settings-nav button").forEach(function (button) {
      button.classList.toggle("is-active", button.dataset.panel === id);
    });
    $all(".settings-panel").forEach(function (panel) {
      panel.hidden = panel.dataset.panel !== id;
    });
    var jump = $("#settingsJump");
    if (jump) jump.value = id;
  }

  function initSettings() {
    if (document.body.dataset.page !== "settings") return;
    var prefs = apiMode()
      ? Object.assign({ private: false, activity: true, likes: true, comments: true, follows: true, messages: true, language: "en", message_pref: "following" }, window.SOCIAL_BOOT.prefs || {})
      : readStore("social_prefs", { private: false, activity: true, likes: true, comments: true, follows: true, messages: true });
    $all(".switch").forEach(function (control) {
      var key = control.dataset.pref;
      if (Object.prototype.hasOwnProperty.call(prefs, key)) {
        control.setAttribute("aria-checked", prefs[key] ? "true" : "false");
      }
      control.addEventListener("click", function () {
        var on = control.getAttribute("aria-checked") !== "true";
        control.setAttribute("aria-checked", on ? "true" : "false");
        prefs[key] = on;
        if (apiMode()) api("prefs", { key: key, value: on ? "1" : "0" });
        else writeStore("social_prefs", prefs);
      });
    });
    $all("[data-panel].settings-nav button, .settings-nav button").forEach(function (button) {
      if (!button.dataset.panel) return;
      button.addEventListener("click", function () {
        showSettings(button.dataset.panel);
        history.replaceState(null, "", "#" + button.dataset.panel);
      });
    });
    var initial = (window.location.hash || "#edit").slice(1);
    if (!$('.settings-panel[data-panel="' + initial + '"]')) initial = "edit";
    showSettings(initial);
    var jump = $("#settingsJump");
    if (jump) {
      jump.value = initial;
      jump.addEventListener("change", function () {
        showSettings(jump.value);
        history.replaceState(null, "", "#" + jump.value);
      });
    }
    var me = currentUser();
    $("#editAvatar").src = me.avatar;
    $("#editName").value = me.name || "";
    $("#editUser").value = me.username || "";
    $("#editSite").value = me.website || "";
    $("#editBio").value = me.bio || "";
    $("#editEmail").value = me.email || "";
    $("#photoInput").addEventListener("change", function () {
      var file = $("#photoInput").files && $("#photoInput").files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function () { $("#editAvatar").src = String(reader.result || ""); };
      reader.readAsDataURL(file);
    });
    $("#changePhoto").addEventListener("click", function () { $("#photoInput").click(); });
    $("#profileForm").addEventListener("submit", function (event) {
      event.preventDefault();
      var username = $("#editUser").value.trim().replace(/\s+/g, "").toLowerCase();
      if (!username || username.length < 3) {
        $("#userError").hidden = false;
        $("#userError").textContent = "Use at least 3 characters, without spaces.";
        return;
      }
      $("#userError").hidden = true;
      if (apiMode()) {
        var fields = {
          name: $("#editName").value.trim(),
          username: username,
          website: $("#editSite").value.trim(),
          bio: $("#editBio").value.trim(),
          email: $("#editEmail").value.trim()
        };
        var photo = $("#photoInput").files && $("#photoInput").files[0];
        if (photo) fields.avatar = photo;
        api("update_profile", fields, function (res) {
          if (!res.ok) {
            $("#userError").hidden = false;
            $("#userError").textContent = res.error || "Could not save your profile.";
            return;
          }
          toast("Profile saved");
          window.location.href = "profile.php";
        });
        return;
      }
      var profile = {
        username: username,
        name: $("#editName").value.trim() || username,
        website: $("#editSite").value.trim(),
        bio: $("#editBio").value.trim(),
        email: $("#editEmail").value.trim(),
        avatar: $("#editAvatar").src
      };
      var saved = writeStore("social_profile", profile);
      var session = readStore("social_session", null);
      if (session) {
        session.username = profile.username;
        session.name = profile.name;
        writeStore("social_session", session);
      }
      applyMe();
      toast(saved ? "Profile saved in this browser" : "This photo is too large to store in the demo");
    });
    $("#passwordForm").addEventListener("submit", function (event) {
      event.preventDefault();
      var current = $("#currentPassword").value;
      var next = $("#newPassword").value;
      var confirm = $("#confirmPassword").value;
      var error = $("#passwordError");
      if (current.length < 6 || next.length < 8) {
        error.hidden = false;
        error.textContent = "Use your current password and a new one with at least 8 characters.";
        return;
      }
      if (next !== confirm) {
        error.hidden = false;
        error.textContent = "The new passwords do not match.";
        return;
      }
      if (apiMode()) {
        api("change_password", { current: current, next: next, confirm: confirm }, function (res) {
          if (!res.ok) {
            error.hidden = false;
            error.textContent = res.error || "Could not update the password.";
            return;
          }
          error.hidden = true;
          event.target.reset();
          toast("Password updated");
        });
        return;
      }
      error.hidden = true;
      event.target.reset();
      toast("Password updated");
    });
    var messagePref = $("#messagePref");
    if (messagePref && apiMode()) {
      messagePref.value = prefs.message_pref || "following";
      messagePref.addEventListener("change", function () {
        api("prefs", { key: "message_pref", value: messagePref.value });
        toast("Saved");
      });
    }
    var blocked = apiMode() ? (window.SOCIAL_BOOT.blocked || []) : readStore("social_blocked", null);
    if (!blocked) {
      blocked = [
        { username: "spam.account", name: "Spam Account", avatar: "assets/images/avatar-sam.jpg" },
        { username: "noise.daily", name: "Noise Daily", avatar: "assets/images/avatar-leo.jpg" }
      ];
      writeStore("social_blocked", blocked);
    }
    renderBlocked(blocked);
    var lang = $("#langPref");
    if (lang) {
      lang.value = prefs.language || "en";
      lang.addEventListener("change", function () {
        prefs.language = lang.value;
        if (apiMode()) api("prefs", { key: "language", value: lang.value });
        else writeStore("social_prefs", prefs);
        toast("Language saved");
      });
    }
  }

  function renderBlocked(list) {
    var box = $("#blockedList");
    if (!box) return;
    box.innerHTML = "";
    if (!list.length) {
      var empty = document.createElement("p");
      empty.className = "muted";
      empty.textContent = "You have not blocked anyone.";
      box.appendChild(empty);
      return;
    }
    list.forEach(function (person) {
      var row = document.createElement("div");
      row.className = "blocked-row";
      var img = document.createElement("img");
      img.className = "avatar-sm";
      img.src = person.avatar;
      img.alt = "";
      var text = document.createElement("div");
      text.className = "grow";
      var strong = document.createElement("strong");
      strong.textContent = person.username;
      var sub = document.createElement("div");
      sub.className = "muted";
      sub.textContent = person.name;
      text.appendChild(strong);
      text.appendChild(sub);
      var button = document.createElement("button");
      button.type = "button";
      button.className = "button button-muted";
      button.textContent = "Unblock";
      button.addEventListener("click", function () {
        if (apiMode()) {
          api("unblock", { username: person.username }, function (res) {
            if (!res.ok) {
              toast(res.error || "Could not unblock");
              return;
            }
            var next = (window.SOCIAL_BOOT.blocked || []).filter(function (item) { return item.username !== person.username; });
            window.SOCIAL_BOOT.blocked = next;
            renderBlocked(next);
            toast("Unblocked @" + person.username);
          });
          return;
        }
        var next = readStore("social_blocked", []).filter(function (item) { return item.username !== person.username; });
        writeStore("social_blocked", next);
        renderBlocked(next);
        toast("Unblocked @" + person.username);
      });
      row.appendChild(img);
      row.appendChild(text);
      row.appendChild(button);
      box.appendChild(row);
    });
  }

  function initNotes() {
    if (document.body.dataset.page !== "notifications") return;
    var read = readStore("social_read_notes", []);
    $all(".notif").forEach(function (item) {
      if (read.indexOf(item.dataset.note) !== -1) item.classList.remove("is-unread");
    });
    var handled = readStore("social_requests", {});
    Object.keys(handled).forEach(function (id) {
      var card = document.querySelector('.request-card[data-note="' + id + '"]');
      if (!card) return;
      if (handled[id] === "declined") card.remove();
      if (handled[id] === "accepted") {
        var actions = $(".request-actions", card);
        if (actions) actions.innerHTML = '<span class="muted">Accepted</span>';
      }
    });
    $all("[data-note-filter]").forEach(function (chip) {
      chip.addEventListener("click", function () {
        $all("[data-note-filter]").forEach(function (item) { item.classList.remove("is-active"); });
        chip.classList.add("is-active");
        var kind = chip.dataset.noteFilter;
        $all(".notif, .request-card").forEach(function (item) {
          item.hidden = kind !== "all" && item.dataset.kind !== kind;
        });
        $all(".notif-group").forEach(function (group) {
          var visible = $all(".notif, .request-card", group).some(function (item) { return !item.hidden; });
          group.hidden = !visible;
        });
      });
    });
  }

  function initReels() {
    if (document.body.dataset.page !== "reels") return;
    var stage = $("#reelsStage");
    if (!stage) return;
    var videos = $all(".reel video");
    if ("IntersectionObserver" in window) {
      var watcher = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          var video = $("video", entry.target);
          if (!video) return;
          if (entry.isIntersecting && entry.intersectionRatio >= 0.7) {
            videos.forEach(function (other) { if (other !== video) other.pause(); });
            var play = video.play();
            if (play && play.catch) play.catch(function () {});
          } else {
            video.pause();
          }
        });
      }, { root: stage, threshold: [0.7] });
      $all(".reel").forEach(function (reel) { watcher.observe(reel); });
    }
    var next = $("#reelNext");
    var prev = $("#reelPrev");
    if (next) next.addEventListener("click", function () { stage.scrollBy({ top: stage.clientHeight, behavior: "smooth" }); });
    if (prev) prev.addEventListener("click", function () { stage.scrollBy({ top: -stage.clientHeight, behavior: "smooth" }); });
    document.addEventListener("keydown", function (event) {
      if (document.body.dataset.page !== "reels") return;
      if (event.target && /input|textarea/i.test(event.target.tagName)) return;
      if (event.key === "ArrowDown") { event.preventDefault(); stage.scrollBy({ top: stage.clientHeight, behavior: "smooth" }); }
      if (event.key === "ArrowUp") { event.preventDefault(); stage.scrollBy({ top: -stage.clientHeight, behavior: "smooth" }); }
    });
  }

  function showError(id, message) {
    var el = document.getElementById(id);
    if (!el) return;
    el.hidden = !message;
    el.textContent = message || "";
  }

  function validEmail(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
  }

  function initAuth() {
    var page = document.body.dataset.page;
    $all(".js-reveal").forEach(function (button) {
      button.addEventListener("click", function () {
        var input = document.getElementById(button.dataset.target);
        if (!input) return;
        var show = input.type === "password";
        input.type = show ? "text" : "password";
        button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
      });
    });
    if (page === "login") {
      if (apiMode()) return;
      var remembered = readStore("social_remember", "");
      if (remembered && $("#loginUser")) $("#loginUser").value = remembered;
      $("#loginForm").addEventListener("submit", function (event) {
        event.preventDefault();
        var identity = $("#loginUser").value.trim();
        var password = $("#loginPassword").value;
        var ok = true;
        if (!identity) { showError("loginUserError", "Enter your email or username."); ok = false; }
        else showError("loginUserError", "");
        if (password.length < 6) { showError("loginPasswordError", "Use at least 6 characters. This demo does not check a real password."); ok = false; }
        else showError("loginPasswordError", "");
        if (!ok) return;
        var username = identity.indexOf("@") !== -1 ? identity.split("@")[0].toLowerCase() : identity.replace(/\s+/g, "").toLowerCase();
        if (isSuspended(username)) {
          showError("loginUserError", "This account is paused. The studio can restore it.");
          return;
        }
        var known = directoryUser(username) || directoryUser(readStore("social_profile", {}).username);
        var profile = readStore("social_profile", {});
        if (profile.username === username) known = Object.assign({}, known || {}, profile);
        writeStore("social_session", { username: username, name: (known && known.name) || username });
        if ($("#rememberMe").checked) writeStore("social_remember", identity);
        else localStorage.removeItem("social_remember");
        window.location.href = "index.html";
      });
    }
    if (page === "register") {
      if (apiMode()) return;
      $("#registerForm").addEventListener("submit", function (event) {
        event.preventDefault();
        var name = $("#regName").value.trim();
        var username = $("#regUser").value.trim().replace(/\s+/g, "").toLowerCase();
        var email = $("#regEmail").value.trim();
        var password = $("#regPassword").value;
        var confirm = $("#regConfirm").value;
        var ok = true;
        if (name.length < 2) { showError("regNameError", "Enter your name."); ok = false; } else showError("regNameError", "");
        if (username.length < 3) { showError("regUserError", "Usernames need at least 3 characters."); ok = false; } else showError("regUserError", "");
        if (!validEmail(email)) { showError("regEmailError", "Enter a valid email address."); ok = false; } else showError("regEmailError", "");
        if (password.length < 8) { showError("regPasswordError", "Use at least 8 characters."); ok = false; } else showError("regPasswordError", "");
        if (password !== confirm) { showError("regConfirmError", "Passwords do not match."); ok = false; } else showError("regConfirmError", "");
        if (!ok) return;
        if (!controlState().signups) {
          showError("regNameError", "New accounts are closed right now.");
          return;
        }
        writeStore("social_profile", {
          name: name,
          username: username,
          email: email,
          bio: "New on SOCIAL.",
          website: "",
          avatar: "assets/images/avatar-alex.jpg"
        });
        writeStore("social_session", { username: username, name: name });
        window.location.href = "index.html";
      });
    }
    if (page === "forgot") {
      if (apiMode()) return;
      $("#forgotForm").addEventListener("submit", function (event) {
        event.preventDefault();
        var email = $("#forgotEmail").value.trim();
        if (!validEmail(email)) {
          showError("forgotError", "Enter the email on your account.");
          return;
        }
        showError("forgotError", "");
        $("#forgotForm").hidden = true;
        $("#forgotSuccess").hidden = false;
        $("#forgotAddress").textContent = email;
      });
    }
  }

  function onClick(event) {
    var closer = event.target.closest(".js-close");
    if (closer) {
      closeOverlay(closer.closest(".overlay"));
    }
    if (event.target.classList && event.target.classList.contains("overlay")) {
      closeOverlay(event.target);
    }
    var create = event.target.closest(".js-open-create");
    if (create) {
      resetCreate();
      applyMe();
      openOverlay($("#createModal"));
    }
    var search = event.target.closest(".js-open-search");
    if (search) openSearch();
    var carousel = event.target.closest(".carousel-btn, .carousel-dot");
    if (carousel) {
      var frame = carousel.closest(".post-media, .split-media");
      if (frame) {
        var current = Number(frame.dataset.slide || 0);
        var slides = $all(".carousel-slide", frame);
        var index = carousel.classList.contains("carousel-dot")
          ? Array.prototype.indexOf.call(carousel.parentElement.children, carousel)
          : current + (carousel.classList.contains("prev") ? -1 : 1);
        index = Math.max(0, Math.min(slides.length - 1, index));
        frame.dataset.slide = String(index);
        slides.forEach(function (slide, item) {
          slide.hidden = item !== index;
          if (item !== index) $all("video", slide).forEach(function (clip) { clip.pause(); });
        });
        var prev = $(".carousel-btn.prev", frame);
        var next = $(".carousel-btn.next", frame);
        if (prev) prev.hidden = index === 0;
        if (next) next.hidden = index === slides.length - 1;
        $all(".carousel-dot", frame).forEach(function (dot, item) { dot.classList.toggle("is-on", item === index); });
      }
    }
    var likeCount = event.target.closest(".like-count");
    if (likeCount) {
      var counted = likeCount.closest("[data-id]");
      if (counted && counted.dataset.owner === "1") openPostLikes(counted.dataset.id);
    }
    var like = event.target.closest(".like-btn");
    if (like) {
      var likedPost = like.closest("[data-id]");
      if (event.target.closest(".js-like-count") && likedPost && likedPost.dataset.owner === "1") {
        openPostLikes(likedPost.dataset.id);
      } else {
        toggleLike(likedPost);
      }
    }
    var save = event.target.closest(".save-btn");
    if (save) toggleSave(save.closest("[data-id]"));
    var follow = event.target.closest(".btn-follow");
    if (follow) toggleFollow(follow);
    var comment = event.target.closest(".js-comment");
    if (comment) openComments(comment.closest("[data-id]"));
    var share = event.target.closest(".js-share");
    if (share) openShare(share.closest("[data-id]"));
    var more = event.target.closest(".js-more");
    if (more) {
      event.stopPropagation();
      openContext(more);
    }
    var preview = event.target.closest(".js-preview");
    if (preview) {
      event.preventDefault();
      openComments(preview);
    }
    var about = event.target.closest("[data-about]");
    if (about) openAbout(about.dataset.about);
    var saved = event.target.closest("#openSaved");
    if (saved) openSaved();
    var logout = event.target.closest(".js-logout");
    if (logout) {
      event.preventDefault();
      localStorage.removeItem("social_session");
      toast("Logged out of this demo");
      setTimeout(function () { window.location.href = "logout.php"; }, 200);
    }
    var play = event.target.closest(".play-toggle");
    if (play) {
      var media = play.parentElement && $("video", play.parentElement);
      if (media) {
        if (media.paused) {
          var pending = media.play();
          if (pending && pending.catch) pending.catch(function () {});
        } else media.pause();
      }
    }
    var sound = event.target.closest(".sound-toggle");
    if (sound) {
      var frame = sound.closest(".post-media, .reel-frame");
      var video = frame && $("video", frame);
      if (video) {
        video.muted = !video.muted;
        var icon = $("i", sound);
        if (icon) icon.className = video.muted ? "bi bi-volume-mute-fill" : "bi bi-volume-up-fill";
        sound.setAttribute("aria-label", video.muted ? "Unmute" : "Mute");
      }
    }
    var note = event.target.closest(".notif");
    if (note && note.dataset.note) {
      note.classList.remove("is-unread");
      if (note.dataset.kind === "like" && note.dataset.post && note.dataset.post !== "0") {
        openPostLikes(note.dataset.post);
      }
      if (apiMode()) api("read_notification", { id: note.dataset.note });
      var read = readStore("social_read_notes", []);
      if (read.indexOf(note.dataset.note) === -1) {
        read.push(note.dataset.note);
        writeStore("social_read_notes", read);
      }
    }
    var accept = event.target.closest(".js-accept");
    if (accept) {
      var card = accept.closest(".request-card");
      if (apiMode()) {
        api("follow_request", { id: card.dataset.note, decision: "accepted" }, function (res) {
          if (!res.ok) {
            toast(res.error || "Could not accept");
            return;
          }
          var actions = $(".request-actions", card);
          if (actions) actions.innerHTML = '<span class="muted">Accepted</span>';
        });
        return;
      }
      var requests = readStore("social_requests", {});
      requests[card.dataset.note] = "accepted";
      writeStore("social_requests", requests);
      var actions = $(".request-actions", card);
      if (actions) {
        actions.innerHTML = "";
        var label = document.createElement("span");
        label.className = "muted";
        label.textContent = "Accepted";
        actions.appendChild(label);
      }
    }
    var decline = event.target.closest(".js-decline");
    if (decline) {
      var requestCard = decline.closest(".request-card");
      if (apiMode()) {
        api("follow_request", { id: requestCard.dataset.note, decision: "declined" }, function (res) {
          if (!res.ok) {
            toast(res.error || "Could not decline");
            return;
          }
          requestCard.remove();
        });
        return;
      }
      var state = readStore("social_requests", {});
      state[requestCard.dataset.note] = "declined";
      writeStore("social_requests", state);
      requestCard.remove();
    }
    var action = event.target.closest("#contextMenu button");
    if (action) {
      var menu = $("#contextMenu");
      var id = menu.dataset.id;
      var root = id ? document.querySelector('[data-id="' + id + '"]') : null;
      if (action.dataset.action === "copy") {
        var link = location.origin + location.pathname.replace(/[^/]*$/, "") + "post.php?id=" + id;
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(link);
        toast("Link copied");
      }
      if (action.dataset.action === "share" && root) openShare(root);
      if (action.dataset.action === "delete" && id) {
        api("delete_post", { post_id: id }, function (res) {
          if (!res.ok) {
            toast(res.error || "Could not delete");
            return;
          }
          if (root) root.remove();
          toast("Post deleted");
        });
      }
      if (action.dataset.action === "unfollow" && root && root.dataset.user) {
        if (apiMode()) {
          api("follow", { username: root.dataset.user, on: "0" }, function () {
            window.SOCIAL_BOOT.follows = followList().filter(function (user) { return user !== root.dataset.user; });
            paint();
            toast("Unfollowed @" + root.dataset.user);
          });
        } else {
          writeStore("social_follows", followList().filter(function (user) { return user !== root.dataset.user; }));
          paint();
          toast("Unfollowed @" + root.dataset.user);
        }
      }
      menu.hidden = true;
    }
  }

  function applyControl() {
    var state = controlState();
    var hidden = {};
    state.hidden.forEach(function (id) { hidden[id] = true; });

    if (!document.querySelector(".site-banner") && state.announcement) {
      var bar = document.createElement("div");
      bar.className = "site-banner";
      bar.textContent = state.announcement;
      document.body.prepend(bar);
      document.body.classList.add("has-banner");
    }

    if (state.maintenance && !document.querySelector(".maintenance")) {
      var wall = document.createElement("div");
      wall.className = "maintenance";
      wall.innerHTML = '<div class="maintenance-card"><img src="assets/icons/logo.svg" alt="" width="32" height="32"><h1>SOCIAL is paused</h1><p>The studio has taken the site offline for a moment.</p><a href="admin/login.php">Open the studio</a></div>';
      document.body.appendChild(wall);
    }

    $all(".post, .reel, .tile, .trend-card, .thread").forEach(function (el) {
      var id = el.dataset.id || "";
      var user = el.dataset.user || "";
      var block = !!hidden[id] || (!!user && isSuspended(user));
      if (el.classList.contains("thread") && isSuspended(id)) block = true;
      el.hidden = block;
      if (state.captions[id]) {
        el.dataset.caption = state.captions[id];
        var text = $(".caption-text", el);
        if (text) text.textContent = state.captions[id];
        var reelCap = $(".reel-caption", el);
        if (reelCap) reelCap.textContent = state.captions[id];
      }
    });

    $all(".story").forEach(function (story) {
      var name = $(".story-name", story);
      if (!name || name.textContent.trim() === "Your story") return;
      story.hidden = isSuspended(name.textContent.trim());
    });

    var feed = $("#feed");
    if (feed) {
      state.featured.slice().reverse().forEach(function (id) {
        var post = feed.querySelector('.post[data-id="' + id + '"]');
        if (post && !post.hidden) feed.prepend(post);
      });
    }

    $all(".post").forEach(function (post) {
      var user = directoryUser(post.dataset.user);
      var name = $(".username", post);
      if (!name || !user) return;
      var badge = $(".verified", name);
      if (user.verified && !badge) {
        name.appendChild(document.createTextNode(" "));
        var icon = document.createElement("i");
        icon.className = "bi bi-patch-check-fill verified";
        icon.setAttribute("aria-label", "Notable");
        name.appendChild(icon);
      }
      if (!user.verified && badge) badge.remove();
    });

    $all(".btn-follow").forEach(function (btn) {
      if (!isSuspended(btn.dataset.user)) return;
      btn.disabled = true;
      btn.textContent = "Paused";
    });

    var closed = $("#signupClosed");
    if (closed) {
      closed.hidden = state.signups;
      var submit = $("#registerForm button[type='submit']");
      if (submit) submit.disabled = !state.signups;
    }
  }

  function init() {
    if (document.body.classList.contains("auth-body")) {
      initAuth();
      applyControl();
      return;
    }
    inject();
    applyMe();
    $all(".js-reveal").forEach(function (button) {
      button.addEventListener("click", function () {
        var input = document.getElementById(button.dataset.target);
        if (!input) return;
        var show = input.type === "password";
        input.type = show ? "text" : "password";
        button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
      });
    });
    initNav();
    initCreate();
    initComments();
    initProfile();
    initSettings();
    initNotes();
    initReels();
    bindMedia(document);
    paint(document);
    applyControl();
    $all("img").forEach(markLoaded);
    $("#copyLink").addEventListener("click", function () {
      var field = $("#shareLink");
      field.select();
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(field.value).then(function () { toast("Link copied"); });
      } else {
        toast("Link copied");
      }
    });
    $("#closeSearch").addEventListener("click", closeSearch);
    $("#drawerBack").addEventListener("click", closeSearch);
    $("#searchInput").addEventListener("input", function () { renderSearch($("#searchInput").value); });
    $("#clearRecent").addEventListener("click", function () {
      writeStore("social_recent", []);
      renderSearch($("#searchInput").value);
    });
    document.addEventListener("click", function (event) {
      onClick(event);
      var menu = $("#moreMenu");
      var more = $("#moreButton");
      if (menu && !menu.hidden && more && !more.contains(event.target) && !menu.contains(event.target)) {
        menu.hidden = true;
        more.setAttribute("aria-expanded", "false");
      }
      var context = $("#contextMenu");
      if (context && !context.hidden && !context.contains(event.target)) context.hidden = true;
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        var searchInput = $("#searchInput");
        if (searchInput && document.activeElement === searchInput && searchInput.value) {
          searchInput.value = "";
          renderSearch("");
          return;
        }
        closeSearch();
        var context = $("#contextMenu");
        if (context) context.hidden = true;
        var more = $("#moreMenu");
        if (more) more.hidden = true;
        var open = $all(".overlay").filter(function (el) { return !el.hidden; });
        if (open.length) closeOverlay(open[open.length - 1]);
      }
      if (event.key === "/" && event.target && !/input|textarea/i.test(event.target.tagName)) {
        event.preventDefault();
        openSearch();
      }
    });
  }

  window.Social = {
    toast: toast,
    directory: DIRECTORY,
    comments: COMMENTS,
    currentUser: currentUser,
    openComments: openComments,
    openShare: openShare,
    paint: paint,
    bindMedia: bindMedia,
    formatCount: formatCount,
    readStore: readStore,
    writeStore: writeStore,
    applyControl: applyControl,
    lockScroll: lockScroll,
    unlockScroll: unlockScroll,
    markLoaded: markLoaded,
    toggleLike: toggleLike,
    api: api
  };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
