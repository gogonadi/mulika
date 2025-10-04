document.addEventListener("DOMContentLoaded", function () {
  // Add New Stock button click handler
  const addNewStockBtn = document.getElementById("addNewStockBtn");
  if (addNewStockBtn) {
    addNewStockBtn.addEventListener("click", function () {
      showStockForm();
    });
  }

  // Initialize filter buttons
  const filterButtons = document.querySelectorAll(".filter-button");
  filterButtons.forEach((button) => {
    button.addEventListener("click", function () {
      filterButtons.forEach((btn) => btn.classList.remove("active"));
      this.classList.add("active");
      filterStock(this.dataset.filter);
    });
  });

  // Initialize search functionality
  const searchInput = document.getElementById("stockSearch");
  if (searchInput) {
    searchInput.addEventListener("input", function () {
      searchStock(this.value);
    });
  }
});

function showStockForm() {
  const form = document.getElementById("stockForm");
  if (form) {
    form.style.display = "block";
    // Scroll form into view
    form.scrollIntoView({ behavior: "smooth", block: "start" });
  }
}

function hideStockForm() {
  const form = document.getElementById("stockForm");
  if (form) {
    form.style.display = "none";
    // Clear form inputs
    const inputs = form.querySelectorAll('input:not([type="hidden"])');
    inputs.forEach((input) => (input.value = ""));
    // Reset select elements
    const selects = form.querySelectorAll("select");
    selects.forEach((select) => (select.selectedIndex = 0));
  }
}

function filterStock(filter) {
  const stockRows = document.querySelectorAll(".data-table tbody tr");
  stockRows.forEach((row) => {
    const quantity = parseFloat(row.children[1].textContent);
    let show = true;

    switch (filter) {
      case "low-stock":
        show = quantity > 0 && quantity <= 10;
        break;
      case "out-of-stock":
        show = quantity <= 0;
        break;
      case "all":
      default:
        show = true;
    }

    row.style.display = show ? "" : "none";
  });
}

function searchStock(query) {
  const stockRows = document.querySelectorAll(".data-table tbody tr");
  query = query.toLowerCase();

  stockRows.forEach((row) => {
    const productName = row.children[0].textContent.toLowerCase();
    row.style.display = productName.includes(query) ? "" : "none";
  });
}

function viewStock(id) {
  // Implement view stock details functionality
  alert("View stock details for ID: " + id);
}
