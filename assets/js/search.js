// ============================================================
// GMS — Search & Results Rendering (Objectives 3 & 4)
//
// Reads location from hidden fields populated by geolocation.js
// Sends POST to api/listings/search.php
// Renders proximity-sorted listing cards
// ============================================================

(function () {
  const searchForm = document.getElementById("searchForm");
  const resultsDiv = document.getElementById("searchResults");
  const resultsCount = document.getElementById("resultsCount");

  if (!searchForm || !resultsDiv) return;

  searchForm.addEventListener("submit", function (e) {
    e.preventDefault();
    runSearch();
  });

  // Also run search when radius changes (instant re-search)
  const radiusSelect = document.getElementById("radius");
  if (radiusSelect) {
    radiusSelect.addEventListener("change", function () {
      const lat = document.getElementById("user_lat")?.value;
      const lon = document.getElementById("user_lon")?.value;
      // Only auto-search if location is already set
      if (lat && lon) runSearch();
    });
  }

  function runSearch() {
    const userLat = document.getElementById("user_lat")?.value.trim();
    const userLon = document.getElementById("user_lon")?.value.trim();
    const radius = parseInt(document.getElementById("radius")?.value || "5");
    const keyword = document.getElementById("keyword")?.value.trim() || "";
    const categoryId = parseInt(
      document.getElementById("category_id")?.value || "0",
    );

    // Validate location is set
    if (!userLat || !userLon) {
      showMessage(
        '📍 Please set your location first — click "Detect My Location" ' +
          "or enter your coordinates manually.",
        "warning",
      );
      return;
    }

    showLoading();

    fetch(window.GMS_SITE_URL + "/api/listings/search.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        user_lat: parseFloat(userLat),
        user_lon: parseFloat(userLon),
        radius: radius,
        keyword: keyword,
        category_id: categoryId,
      }),
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          renderResults(data.listings, data.count, radius);
        } else {
          showMessage(data.message, "error");
        }
      })
      .catch(() => {
        showMessage("An error occurred. Please try again.", "error");
      });
  }

  // ============================================================
  // OBJ 4 — Render listing cards
  // ============================================================
  function renderResults(listings, count, radius) {
    resultsDiv.innerHTML = "";

    if (resultsCount) {
      const radiusLabel =
        radius === "all" || radius === 0
          ? "across all distances"
          : "within " + radius + " km";
      resultsCount.textContent =
        count > 0
          ? "Found " +
            count +
            " product" +
            (count !== 1 ? "s" : "") +
            " " +
            radiusLabel
          : "";
    }

    if (count === 0) {
      resultsDiv.innerHTML =
        '<div class="empty-state">' +
        "<p>No products found within " +
        radius +
        " km of your location.</p>" +
        "<p>Try selecting a larger radius or a different keyword.</p>" +
        "</div>";
      return;
    }

    listings.forEach(function (l) {
      const card = document.createElement("div");
      card.className = "listing-card";

      // Image — use absolute URL so it works from any page depth
      const imgSrc =
        l.image_path && l.image_path !== "uploads/listings/placeholder.jpg"
          ? window.GMS_SITE_URL + "/" + l.image_path
          : null;

      card.innerHTML =
        '<div class="card-image">' +
        (imgSrc
          ? '<img src="' + imgSrc + '" alt="' + l.title + '" loading="lazy">'
          : '<div class="no-image">No Image</div>') +
        "</div>" +
        '<div class="card-body">' +
        '<div class="card-category">' +
        l.category +
        "</div>" +
        '<h3 class="card-title">' +
        l.title +
        "</h3>" +
        '<div class="card-price">' +
        l.price +
        "</div>" +
        '<p class="card-desc">' +
        l.description +
        "</p>" +
        '<div class="card-meta">' +
        '<span class="card-location">📍 ' +
        l.location_name +
        "</span>" +
        '<span class="card-distance">🏃 ' +
        l.distance_label +
        "</span>" +
        "</div>" +
        '<a href="' +
        l.listing_url +
        "&dist=" +
        l.distance_km +
        '" class="btn btn-primary btn-block">' +
        "View Details" +
        "</a>" +
        "</div>";

      resultsDiv.appendChild(card);
    });
  }

  function showLoading() {
    if (resultsCount) resultsCount.textContent = "";
    resultsDiv.innerHTML =
      '<div class="loading-state">' +
      '<div class="spinner"></div>' +
      "<p>Searching nearby listings...</p>" +
      "</div>";
  }

  function showMessage(msg, type) {
    if (resultsCount) resultsCount.textContent = "";
    resultsDiv.innerHTML =
      '<div class="empty-state empty-state-' +
      type +
      '">' +
      "<p>" +
      msg +
      "</p>" +
      "</div>";
  }
})();
