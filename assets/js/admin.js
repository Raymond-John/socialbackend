(function () {
  var SESSION = "social_admin_session";
  var KEY = "social_control";

  var PEOPLE = [
    { username: "alexmorgan", name: "Alex Morgan", avatar: "assets/images/avatar-alex.jpg", followers: "1,284", verified: false },
    { username: "maya.chen", name: "Maya Chen", avatar: "assets/images/avatar-maya.jpg", followers: "48.2k", verified: true },
    { username: "jordan.lee", name: "Jordan Lee", avatar: "assets/images/avatar-jordan.jpg", followers: "12.4k", verified: false },
    { username: "lena.okoye", name: "Lena Okoye", avatar: "assets/images/avatar-lena.jpg", followers: "90.1k", verified: true },
    { username: "noah.kline", name: "Noah Kline", avatar: "assets/images/avatar-noah.jpg", followers: "3,402", verified: false },
    { username: "sofia.alves", name: "Sofia Alves", avatar: "assets/images/avatar-sofia.jpg", followers: "22.8k", verified: false },
    { username: "ethan.brooks", name: "Ethan Brooks", avatar: "assets/images/avatar-ethan.jpg", followers: "8,910", verified: false },
    { username: "aria.patel", name: "Aria Patel", avatar: "assets/images/avatar-aria.jpg", followers: "640", verified: false },
    { username: "leo.martin", name: "Leo Martin", avatar: "assets/images/avatar-leo.jpg", followers: "15.6k", verified: false },
    { username: "priya.shah", name: "Priya Shah", avatar: "assets/images/avatar-priya.jpg", followers: "5,221", verified: false },
    { username: "sam.okonkwo", name: "Sam Okonkwo", avatar: "assets/images/avatar-sam.jpg", followers: "2,104", verified: false },
    { username: "nina.berg", name: "Nina Berg", avatar: "assets/images/avatar-nina.jpg", followers: "31.4k", verified: true }
  ];

  var CONTENT = [
    { id: "p1", kind: "Feed", user: "maya.chen", caption: "Late light on the water. The city feels softer after seven.", image: "assets/images/post-15.jpg" },
    { id: "p2", kind: "Feed", user: "jordan.lee", caption: "New beans from the roaster downstairs. Cardamom, cocoa, a little smoke.", image: "assets/images/post-03.jpg" },
    { id: "p3", kind: "Feed", user: "lena.okoye", caption: "The water went glass-flat just before sunset.", image: "assets/images/post-01.jpg" },
    { id: "p4", kind: "Feed", user: "noah.kline", caption: "Sunday sauce, three hours, worth it.", image: "assets/images/post-04.jpg" },
    { id: "p5", kind: "Feed", user: "sofia.alves", caption: "Fitting notes from this morning. Wool, bone buttons, one pocket moved.", image: "assets/images/post-05.jpg" },
    { id: "p6", kind: "Feed", user: "ethan.brooks", caption: "Night drive, windows down.", image: "assets/images/post-11.jpg" },
    { id: "r1", kind: "Reels", user: "maya.chen", caption: "The tram was empty. I stayed for one more stop.", image: "assets/images/post-15.jpg" },
    { id: "r2", kind: "Reels", user: "lena.okoye", caption: "Holding the frame until the water went still.", image: "assets/images/post-08.jpg" },
    { id: "r3", kind: "Reels", user: "sam.okonkwo", caption: "Low light, loud room, one song left.", image: "assets/images/post-12.jpg" },
    { id: "r4", kind: "Reels", user: "ethan.brooks", caption: "Windows down until the city started again.", image: "assets/images/post-11.jpg" },
    { id: "t1", kind: "Explore", user: "lena.okoye", caption: "Glass-flat water, just before sunset.", image: "assets/images/post-01.jpg" },
    { id: "t2", kind: "Explore", user: "leo.martin", caption: "The city after the shops close.", image: "assets/images/post-19.jpg" },
    { id: "t3", kind: "Explore", user: "sofia.alves", caption: "Wool, bone buttons, one pocket moved.", image: "assets/images/post-05.jpg" },
    { id: "t4", kind: "Explore", user: "noah.kline", caption: "Set the table before anyone arrives.", image: "assets/images/post-09.jpg" },
    { id: "e1", kind: "Explore", user: "maya.chen", caption: "Late light on the water in Lisbon.", image: "assets/images/post-15.jpg" },
    { id: "e2", kind: "Explore", user: "noah.kline", caption: "Sunday sauce, three hours.", image: "assets/images/post-04.jpg" },
    { id: "e3", kind: "Explore", user: "nina.berg", caption: "Window light, four o'clock.", image: "assets/images/post-22.jpg" },
    { id: "e4", kind: "Explore", user: "leo.martin", caption: "A white room that holds the afternoon.", image: "assets/images/post-10.jpg" },
    { id: "e5", kind: "Explore", user: "aria.patel", caption: "After the rain, the valley steamed.", image: "assets/images/post-02.jpg" },
    { id: "e6", kind: "Explore", user: "sam.okonkwo", caption: "The room before the encore.", image: "assets/images/post-12.jpg" },
    { id: "e7", kind: "Explore", user: "lena.okoye", caption: "The long way across the lake.", image: "assets/images/post-08.jpg" },
    { id: "e8", kind: "Explore", user: "priya.shah", caption: "Service starts when the room goes quiet.", image: "assets/images/post-17.jpg" },
    { id: "e9", kind: "Explore", user: "sofia.alves", caption: "A fabric run between fittings.", image: "assets/images/post-16.jpg" },
    { id: "e10", kind: "Explore", user: "aria.patel", caption: "Fog sitting in the trees.", image: "assets/images/post-14.jpg" },
    { id: "e11", kind: "Explore", user: "leo.martin", caption: "The shop before it opens.", image: "assets/images/post-13.jpg" },
    { id: "e12", kind: "Explore", user: "sam.okonkwo", caption: "Low light, loud room.", image: "assets/images/post-23.jpg" },
    { id: "e13", kind: "Explore", user: "maya.chen", caption: "One more block before the tram.", image: "assets/images/post-06.jpg" },
    { id: "e14", kind: "Explore", user: "ethan.brooks", caption: "The ridge held the last light.", image: "assets/images/post-07.jpg" },
    { id: "e15", kind: "Explore", user: "jordan.lee", caption: "Cardamom, cocoa, a little smoke.", image: "assets/images/post-03.jpg" },
    { id: "e16", kind: "Explore", user: "ethan.brooks", caption: "The road went quiet for an hour.", image: "assets/images/post-20.jpg" },
    { id: "e17", kind: "Explore", user: "nina.berg", caption: "A coat for the walk home.", image: "assets/images/post-21.jpg" },
    { id: "e18", kind: "Explore", user: "aria.patel", caption: "Market flowers, still wet.", image: "assets/images/post-24.jpg" }
  ];

  var COMMENTS = [
    { id: "p1", user: "jordan.lee", text: "The light in this is unreal." },
    { id: "p1", user: "noah.kline", text: "Sending this to everyone who needs a trip." },
    { id: "p2", user: "sofia.alves", text: "That cardamom note sounds perfect." },
    { id: "p3", user: "maya.chen", text: "I can hear how quiet it was." },
    { id: "p4", user: "priya.shah", text: "Three hours well spent." },
    { id: "p5", user: "lena.okoye", text: "The pocket move makes the whole coat." },
    { id: "p6", user: "sam.okonkwo", text: "The score on this drive is stuck in my head." }
  ];

  var filter = "all";
  var peopleQuery = "";
  var editingId = "";
  var dangerMode = "";

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function read(key, fallback) {
    try {
      var raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (err) {
      return fallback;
    }
  }

  function write(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
  }

  function seedReports() {
    return [
      { id: "rep1", kind: "Post", target: "p4", user: "noah.kline", reason: "Caption looks like spam.", status: "open", time: "Today" },
      { id: "rep2", kind: "Account", target: "sam.okonkwo", user: "sam.okonkwo", reason: "Repeated unsolicited messages.", status: "open", time: "Yesterday" },
      { id: "rep3", kind: "Reel", target: "r3", user: "sam.okonkwo", reason: "Audio may not be cleared for the demo.", status: "open", time: "Earlier" }
    ];
  }

  function load() {
    var saved = read(KEY, {});
    var state = {
      announcement: saved.announcement || "",
      maintenance: !!saved.maintenance,
      signups: saved.signups !== false,
      hidden: saved.hidden || [],
      featured: saved.featured || [],
      captions: saved.captions || {},
      users: saved.users || {},
      removedComments: saved.removedComments || [],
      reports: Array.isArray(saved.reports) ? saved.reports : seedReports(),
      audit: saved.audit || []
    };
    if (!Array.isArray(saved.reports)) write(KEY, state);
    return state;
  }

  function save(state) { write(KEY, state); }

  function note(state, action) {
    state.audit.unshift({ action: action, time: "Just now" });
    state.audit = state.audit.slice(0, 8);
  }

  function showError(id, message) {
    var el = document.getElementById(id);
    if (!el) return;
    el.hidden = !message;
    el.textContent = message || "";
  }

  function bindLogin() {
    var form = $("#adminLogin");
    if (!form) return;
    if (read(SESSION, null)) {
      window.location.href = "index.html";
      return;
    }
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var user = $("#adminUser").value.trim().toLowerCase();
      var pass = $("#adminPass").value;
      var ok = true;
      if (!user) { showError("adminUserError", "Enter the studio username."); ok = false; }
      else showError("adminUserError", "");
      if (!pass) { showError("adminPassError", "Enter the studio password."); ok = false; }
      else showError("adminPassError", "");
      if (!ok) return;
      if (user !== "admin" || pass !== "studio") {
        showError("adminPassError", "That studio sign-in does not match. Use admin / studio.");
        return;
      }
      write(SESSION, { name: "Studio" });
      window.location.href = "index.html";
    });
  }

  function memberPosts() {
    return read("social_posts", []).filter(function (post) { return post && post.id; }).map(function (post) {
      return {
        id: post.id,
        kind: "Member",
        user: post.user || "member",
        caption: post.caption || "Untitled post",
        image: post.type === "video" ? "assets/images/post-11.jpg" : (post.src || "assets/images/post-10.jpg")
      };
    });
  }

  function catalog() {
    return CONTENT.concat(memberPosts());
  }

  function asset(path) {
    if (!path) return "";
    if (path.indexOf("data:") === 0 || path.indexOf("blob:") === 0 || path.indexOf("../") === 0 || /^https?:/.test(path)) return path;
    return "../" + path;
  }

  function empty(text) {
    var p = document.createElement("p");
    p.className = "empty-state";
    p.textContent = text;
    return p;
  }

  function button(label, className, action, id) {
    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = className;
    btn.textContent = label;
    btn.dataset.action = action;
    if (id) btn.dataset.id = id;
    return btn;
  }

  function tableShell(headers) {
    var wrap = document.createElement("div");
    wrap.className = "table-wrap";
    var table = document.createElement("table");
    table.className = "mgmt";
    var head = document.createElement("thead");
    var row = document.createElement("tr");
    headers.forEach(function (label) {
      var cell = document.createElement("th");
      cell.textContent = label;
      row.appendChild(cell);
    });
    head.appendChild(row);
    var body = document.createElement("tbody");
    table.appendChild(head);
    table.appendChild(body);
    wrap.appendChild(table);
    return { wrap: wrap, body: body };
  }

  function pill(text, kind) {
    var span = document.createElement("span");
    span.className = "pill" + (kind ? " " + kind : "");
    span.textContent = text;
    return span;
  }

  function renderOverview(state) {
    var live = catalog().filter(function (item) { return state.hidden.indexOf(item.id) === -1; }).length;
    var open = state.reports.filter(function (item) { return item.status === "open"; }).length;
    var likes = read("social_likes", []).length;
    var stats = [
      { label: "Accounts", value: String(PEOPLE.length), hint: "In the directory" },
      { label: "Live posts", value: String(live), hint: "Visible on the site" },
      { label: "Open reports", value: String(open), hint: "Waiting for a decision" },
      { label: "Likes saved", value: String(likes), hint: "Stored in this browser" }
    ];
    var grid = $("#statGrid");
    grid.innerHTML = "";
    stats.forEach(function (item) {
      var card = document.createElement("article");
      card.className = "stat-card";
      var span = document.createElement("span");
      span.textContent = item.label;
      var strong = document.createElement("strong");
      strong.textContent = item.value;
      var hint = document.createElement("em");
      hint.textContent = item.hint;
      card.appendChild(span);
      card.appendChild(strong);
      card.appendChild(hint);
      grid.appendChild(card);
    });

    var audit = $("#auditList");
    audit.innerHTML = "";
    if (!state.audit.length) audit.appendChild(empty("No studio actions yet."));
    state.audit.forEach(function (item) {
      var li = document.createElement("li");
      var span = document.createElement("span");
      span.textContent = item.action;
      var time = document.createElement("time");
      time.textContent = item.time;
      li.appendChild(span);
      li.appendChild(time);
      audit.appendChild(li);
    });

    var status = $("#statusList");
    status.innerHTML = "";
    [
      ["Site", state.maintenance ? "Paused" : "Live", state.maintenance ? "is-warn" : "is-on"],
      ["New accounts", state.signups ? "Open" : "Closed", state.signups ? "is-on" : ""],
      ["Announcement", state.announcement ? "Showing" : "Off", state.announcement ? "is-on" : ""]
    ].forEach(function (row) {
      var li = document.createElement("li");
      var span = document.createElement("span");
      span.textContent = row[0];
      var pill = document.createElement("span");
      pill.className = "pill " + row[2];
      pill.textContent = row[1];
      li.appendChild(span);
      li.appendChild(pill);
      status.appendChild(li);
    });
  }

  function renderContent(state) {
    var list = $("#contentList");
    list.innerHTML = "";
    if (filter === "Comments") {
      var comments = COMMENTS.filter(function (item) {
        return state.removedComments.indexOf(item.id + "::" + item.user + "::" + item.text) === -1;
      });
      var extras = read("social_comments", {});
      Object.keys(extras).forEach(function (id) {
        (extras[id] || []).forEach(function (item) {
          if (state.removedComments.indexOf(id + "::" + item.user + "::" + item.text) === -1) {
            comments.push({ id: id, user: item.user, text: item.text });
          }
        });
      });
      if (!comments.length) {
        list.appendChild(empty("No comments left to review."));
        return;
      }
      var commentTable = tableShell(["Author", "On", "Comment", ""]);
      comments.forEach(function (item) {
        var row = document.createElement("tr");
        var author = document.createElement("td");
        author.textContent = item.user;
        var on = document.createElement("td");
        on.appendChild(pill(item.id));
        var text = document.createElement("td");
        text.textContent = item.text;
        var actions = document.createElement("td");
        var box = document.createElement("div");
        box.className = "row-actions";
        box.appendChild(button("Remove", "button button-muted", "remove-comment", item.id + "::" + item.user + "::" + item.text));
        actions.appendChild(box);
        row.appendChild(author);
        row.appendChild(on);
        row.appendChild(text);
        row.appendChild(actions);
        commentTable.body.appendChild(row);
      });
      list.appendChild(commentTable.wrap);
      return;
    }

    var items = catalog().filter(function (item) {
      return filter === "all" || item.kind === filter;
    });
    if (!items.length) {
      list.appendChild(empty("Nothing in this group yet."));
      return;
    }
    var table = tableShell(["Item", "Type", "Status", ""]);
    items.forEach(function (item) {
      var hidden = state.hidden.indexOf(item.id) !== -1;
      var featured = state.featured.indexOf(item.id) !== -1;
      var row = document.createElement("tr");
      var who = document.createElement("td");
      var person = document.createElement("div");
      person.className = "who";
      var img = document.createElement("img");
      img.className = "thumb";
      img.alt = "";
      img.src = asset(item.image);
      var copy = document.createElement("div");
      var strong = document.createElement("strong");
      strong.textContent = item.user;
      var caption = document.createElement("p");
      caption.textContent = state.captions[item.id] || item.caption;
      copy.appendChild(strong);
      copy.appendChild(caption);
      person.appendChild(img);
      person.appendChild(copy);
      who.appendChild(person);
      var kind = document.createElement("td");
      kind.appendChild(pill(item.kind));
      var status = document.createElement("td");
      status.appendChild(pill(hidden ? "Hidden" : "Live", hidden ? "is-warn" : "is-live"));
      if (featured) {
        status.appendChild(document.createTextNode(" "));
        status.appendChild(pill("Featured", "is-on"));
      }
      var actions = document.createElement("td");
      var box = document.createElement("div");
      box.className = "row-actions";
      box.appendChild(button(hidden ? "Restore" : "Hide", "button button-muted", hidden ? "restore" : "hide", item.id));
      if (item.kind === "Feed" || item.kind === "Member") {
        box.appendChild(button(featured ? "Unfeature" : "Feature", "button button-muted", "feature", item.id));
      }
      box.appendChild(button("Caption", "button button-muted", "caption", item.id));
      if (item.kind === "Member") box.appendChild(button("Delete", "button button-muted", "delete", item.id));
      actions.appendChild(box);
      row.appendChild(who);
      row.appendChild(kind);
      row.appendChild(status);
      row.appendChild(actions);
      table.body.appendChild(row);
    });
    list.appendChild(table.wrap);
  }

  function flagsFor(state, username, fallbackVerified) {
    var flags = state.users[username] || {};
    return {
      suspended: !!flags.suspended,
      verified: typeof flags.verified === "boolean" ? flags.verified : !!fallbackVerified
    };
  }

  function renderPeople(state) {
    var list = $("#peopleList");
    list.innerHTML = "";
    var query = peopleQuery.trim().toLowerCase();
    var people = PEOPLE.filter(function (person) {
      return !query || person.username.indexOf(query) !== -1 || person.name.toLowerCase().indexOf(query) !== -1;
    });
    if (!people.length) {
      list.appendChild(empty("No accounts match that search."));
      return;
    }
    var table = tableShell(["Account", "Followers", "Standing", ""]);
    people.forEach(function (person) {
      var flags = flagsFor(state, person.username, person.verified);
      var row = document.createElement("tr");
      var whoCell = document.createElement("td");
      var who = document.createElement("div");
      who.className = "who";
      var img = document.createElement("img");
      img.className = "avatar";
      img.alt = "";
      img.src = asset(person.avatar);
      var copy = document.createElement("div");
      var strong = document.createElement("strong");
      strong.textContent = person.username;
      var name = document.createElement("p");
      name.textContent = person.name;
      copy.appendChild(strong);
      copy.appendChild(name);
      who.appendChild(img);
      who.appendChild(copy);
      whoCell.appendChild(who);
      var followers = document.createElement("td");
      followers.textContent = person.followers;
      var standing = document.createElement("td");
      standing.appendChild(pill(flags.verified ? "Verified" : "Standard", flags.verified ? "is-on" : ""));
      standing.appendChild(document.createTextNode(" "));
      standing.appendChild(pill(flags.suspended ? "Paused" : "Active", flags.suspended ? "is-warn" : "is-live"));
      var actions = document.createElement("td");
      var box = document.createElement("div");
      box.className = "row-actions";
      box.appendChild(button(flags.verified ? "Unverify" : "Verify", "button button-muted", "verify", person.username));
      box.appendChild(button(flags.suspended ? "Restore" : "Pause", "button button-muted", "suspend", person.username));
      actions.appendChild(box);
      row.appendChild(whoCell);
      row.appendChild(followers);
      row.appendChild(standing);
      row.appendChild(actions);
      table.body.appendChild(row);
    });
    list.appendChild(table.wrap);
  }

  function renderReports(state) {
    var list = $("#reportList");
    list.innerHTML = "";
    var open = state.reports.filter(function (item) { return item.status === "open"; });
    if (!open.length) {
      list.appendChild(empty("No open reports."));
      return;
    }
    var table = tableShell(["Report", "Target", "Reason", "When", ""]);
    open.forEach(function (item) {
      var row = document.createElement("tr");
      var kind = document.createElement("td");
      kind.appendChild(pill(item.kind, "is-warn"));
      var target = document.createElement("td");
      var strong = document.createElement("strong");
      strong.textContent = item.target;
      target.appendChild(strong);
      var reason = document.createElement("td");
      reason.textContent = item.reason;
      var when = document.createElement("td");
      when.textContent = item.time;
      var actions = document.createElement("td");
      var box = document.createElement("div");
      box.className = "row-actions";
      box.appendChild(button("Resolve", "button button-primary", "resolve", item.id));
      box.appendChild(button("Dismiss", "button button-muted", "dismiss", item.id));
      actions.appendChild(box);
      row.appendChild(kind);
      row.appendChild(target);
      row.appendChild(reason);
      row.appendChild(when);
      row.appendChild(actions);
      table.body.appendChild(row);
    });
    list.appendChild(table.wrap);
  }

  function renderStudio(state) {
    $("#announceText").value = state.announcement;
    $("#switchMaintenance").setAttribute("aria-checked", state.maintenance ? "true" : "false");
    $("#switchSignups").setAttribute("aria-checked", state.signups ? "true" : "false");
  }

  function paint() {
    var state = load();
    var page = document.body.dataset.page;
    if (page === "overview") renderOverview(state);
    if (page === "content") renderContent(state);
    if (page === "people") renderPeople(state);
    if (page === "reports") renderReports(state);
    if (page === "settings") renderStudio(state);
  }

  function listen(id, event, fn) {
    var el = document.getElementById(id);
    if (el) el.addEventListener(event, fn);
  }

  function boot() {
    if (!read(SESSION, null)) {
      window.location.href = "login.html";
      return;
    }
    load();
    paint();

    listen("adminSignOut", "click", function () {
      localStorage.removeItem(SESSION);
      window.location.href = "login.html";
    });

    listen("contentFilters", "click", function (event) {
      var chip = event.target.closest("[data-filter]");
      if (!chip) return;
      filter = chip.dataset.filter;
      $all("#contentFilters .chip").forEach(function (item) {
        item.classList.toggle("is-active", item === chip);
      });
      renderContent(load());
    });

    listen("contentList", "click", onContentClick);
    listen("peopleList", "click", onPeopleClick);
    listen("reportList", "click", onReportClick);
    listen("peopleSearch", "input", function () {
      peopleQuery = $("#peopleSearch").value;
      renderPeople(load());
    });

    listen("announceForm", "submit", function (event) {
      event.preventDefault();
      var state = load();
      state.announcement = $("#announceText").value.trim();
      note(state, state.announcement ? "Updated the announcement" : "Cleared the announcement");
      save(state);
      paint();
    });

    listen("switchMaintenance", "click", function () {
      var state = load();
      state.maintenance = !state.maintenance;
      note(state, state.maintenance ? "Paused the site" : "Brought the site back");
      save(state);
      paint();
    });

    listen("switchSignups", "click", function () {
      var state = load();
      state.signups = !state.signups;
      note(state, state.signups ? "Opened new accounts" : "Closed new accounts");
      save(state);
      paint();
    });

    listen("resetStudio", "click", function () { askDanger("studio"); });
    listen("clearActivity", "click", function () { askDanger("activity"); });
    listen("dangerCancel", "click", closeDanger);
    listen("dangerConfirm", "click", confirmDanger);

    listen("captionCancel", "click", closeCaption);
    listen("captionForm", "submit", function (event) {
      event.preventDefault();
      if (!editingId) return;
      var state = load();
      var value = $("#captionInput").value.trim();
      if (value) state.captions[editingId] = value;
      else delete state.captions[editingId];
      if (editingId.indexOf("local-") === 0) {
        var posts = read("social_posts", []);
        posts.forEach(function (post) {
          if (post.id === editingId) post.caption = value;
        });
        write("social_posts", posts);
      }
      note(state, "Edited caption " + editingId);
      save(state);
      closeCaption();
      paint();
    });
    listen("captionModal", "click", function (event) {
      if (event.target === $("#captionModal")) closeCaption();
    });
  }

  function askDanger(mode) {
    dangerMode = mode;
    $("#dangerNote").hidden = false;
    $("#dangerActions").hidden = false;
    $("#dangerNote").textContent = mode === "studio"
      ? "This restores hidden posts, captions, accounts, reports, and the announcement."
      : "This clears likes, follows, saved posts, member posts, and messages stored in this browser.";
  }

  function closeDanger() {
    dangerMode = "";
    $("#dangerNote").hidden = true;
    $("#dangerActions").hidden = true;
  }

  function confirmDanger() {
    if (dangerMode === "studio") {
      localStorage.removeItem(KEY);
    }
    if (dangerMode === "activity") {
      ["social_likes", "social_saves", "social_follows", "social_posts", "social_comments", "social_threads", "social_read_notes", "social_requests", "social_recent", "social_my_stories", "social_seen_stories"].forEach(function (key) {
        localStorage.removeItem(key);
      });
      var state = load();
      note(state, "Cleared member activity");
      save(state);
    }
    closeDanger();
    paint();
  }

  function closeCaption() {
    editingId = "";
    $("#captionModal").hidden = true;
  }

  function onContentClick(event) {
    var btn = event.target.closest("[data-action]");
    if (!btn) return;
    var state = load();
    var id = btn.dataset.id;
    var action = btn.dataset.action;
    if (action === "hide" && state.hidden.indexOf(id) === -1) {
      state.hidden.push(id);
      note(state, "Hid " + id);
    }
    if (action === "restore") {
      state.hidden = state.hidden.filter(function (item) { return item !== id; });
      note(state, "Restored " + id);
    }
    if (action === "feature") {
      if (state.featured.indexOf(id) === -1) {
        state.featured.unshift(id);
        note(state, "Featured " + id);
      } else {
        state.featured = state.featured.filter(function (item) { return item !== id; });
        note(state, "Removed feature " + id);
      }
    }
    if (action === "delete") {
      write("social_posts", read("social_posts", []).filter(function (post) { return post.id !== id; }));
      state.hidden = state.hidden.filter(function (item) { return item !== id; });
      state.featured = state.featured.filter(function (item) { return item !== id; });
      note(state, "Deleted member post " + id);
    }
    if (action === "remove-comment") {
      if (state.removedComments.indexOf(id) === -1) state.removedComments.push(id);
      note(state, "Removed a comment");
    }
    if (action === "caption") {
      var item = catalog().filter(function (entry) { return entry.id === id; })[0];
      editingId = id;
      $("#captionMeta").textContent = item ? item.user + " · " + item.id : id;
      $("#captionInput").value = state.captions[id] || (item ? item.caption : "");
      $("#captionModal").hidden = false;
      $("#captionInput").focus();
      return;
    }
    save(state);
    paint();
  }

  function onPeopleClick(event) {
    var btn = event.target.closest("[data-action]");
    if (!btn) return;
    var state = load();
    var username = btn.dataset.id;
    var person = PEOPLE.filter(function (item) { return item.username === username; })[0];
    var flags = flagsFor(state, username, person && person.verified);
    if (btn.dataset.action === "suspend") {
      flags.suspended = !flags.suspended;
      note(state, (flags.suspended ? "Paused @" : "Restored @") + username);
    }
    if (btn.dataset.action === "verify") {
      flags.verified = !flags.verified;
      note(state, (flags.verified ? "Verified @" : "Removed verification from @") + username);
    }
    state.users[username] = flags;
    save(state);
    paint();
  }

  function onReportClick(event) {
    var btn = event.target.closest("[data-action]");
    if (!btn) return;
    var state = load();
    var report = null;
    state.reports.forEach(function (item) { if (item.id === btn.dataset.id) report = item; });
    if (!report) return;
    if (btn.dataset.action === "dismiss") {
      report.status = "dismissed";
      note(state, "Dismissed report " + report.id);
    }
    if (btn.dataset.action === "resolve") {
      report.status = "resolved";
      if (report.kind === "Account") {
        var flags = state.users[report.target] || {};
        flags.suspended = true;
        state.users[report.target] = flags;
      } else if (state.hidden.indexOf(report.target) === -1) {
        state.hidden.push(report.target);
      }
      note(state, "Resolved report " + report.id);
    }
    save(state);
    paint();
  }

  if (document.body.dataset.page === "admin-login") bindLogin();
  else if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
