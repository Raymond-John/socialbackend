(function () {
  function onReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  onReady(function () {
    if (document.body.dataset.page !== "explore") return;
    var search = document.getElementById("exploreSearch");
    var suggest = document.getElementById("exploreSuggest");
    var empty = document.getElementById("exploreEmpty");
    var tiles = Array.prototype.slice.call(document.querySelectorAll(".tile, .trend-card"));
    var active = "all";

    function apply() {
      var q = search.value.trim().toLowerCase();
      var shown = 0;
      tiles.forEach(function (tile) {
        var hay = ((tile.dataset.user || "") + " " + (tile.dataset.caption || "") + " " + (tile.dataset.category || "")).toLowerCase();
        var categoryOk = active === "all" || tile.dataset.category === active;
        var ok = categoryOk && (!q || hay.indexOf(q) !== -1);
        tile.hidden = !ok;
        if (ok && tile.classList.contains("tile")) shown += 1;
      });
      if (empty) empty.hidden = shown !== 0;
    }

    document.querySelectorAll("[data-filter]").forEach(function (chip) {
      chip.addEventListener("click", function () {
        active = chip.dataset.filter;
        document.querySelectorAll("[data-filter]").forEach(function (item) {
          item.classList.toggle("is-active", item === chip);
        });
        apply();
      });
    });

    function renderSuggest() {
      if (!window.Social) return;
      var q = search.value.trim().toLowerCase();
      suggest.innerHTML = "";
      var people = Social.directory.filter(function (user) {
        return !q || user.username.indexOf(q) !== -1 || user.name.toLowerCase().indexOf(q) !== -1;
      }).slice(0, 5);
      if (!people.length) {
        suggest.hidden = true;
        return;
      }
      people.forEach(function (user) {
        var link = document.createElement("a");
        link.className = "result-row";
        link.href = "profile.php?u=" + encodeURIComponent(user.username);
        var img = document.createElement("img");
        img.className = "avatar-sm";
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
        suggest.appendChild(link);
      });
      suggest.hidden = false;
    }

    search.addEventListener("input", function () {
      apply();
      renderSuggest();
    });
    search.addEventListener("focus", renderSuggest);
    document.addEventListener("click", function (event) {
      if (!event.target.closest(".search-field")) suggest.hidden = true;
    });

    var params = new URLSearchParams(window.location.search);
    var q = params.get("q");
    if (q) {
      search.value = q;
      apply();
    }
  });
})();
