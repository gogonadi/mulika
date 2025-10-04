// Search functionality
document.querySelector(".search-input").addEventListener("input", function (e) {
  const searchTerm = e.target.value.toLowerCase();
  const tableRows = document.querySelectorAll(".data-table tbody tr");

  tableRows.forEach((row) => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(searchTerm) ? "" : "none";
  });
});

// Export sales report
function exportSalesReport() {
  const table = document.querySelector(".data-table");
  const rows = Array.from(table.querySelectorAll("tr"));

  let csvContent = "data:text/csv;charset=utf-8,";

  // Get headers
  const headers = Array.from(rows[0].querySelectorAll("th"))
    .map((header) => `"${header.textContent}"`)
    .join(",");
  csvContent += headers + "\n";

  // Get data rows
  rows.slice(1).forEach((row) => {
    const cells = Array.from(row.querySelectorAll("td"))
      .map((cell) => `"${cell.textContent}"`)
      .join(",");
    csvContent += cells + "\n";
  });

  // Create download link
  const encodedUri = encodeURI(csvContent);
  const link = document.createElement("a");
  link.setAttribute("href", encodedUri);
  link.setAttribute(
    "download",
    `sales_report_${new Date().toISOString().split("T")[0]}.csv`
  );

  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// Animate summary cards on page load
document.addEventListener("DOMContentLoaded", function () {
  const cards = document.querySelectorAll(".summary-card");
  cards.forEach((card, index) => {
    setTimeout(() => {
      card.style.opacity = "1";
      card.style.transform = "translateY(0)";
    }, index * 100);
  });
});
