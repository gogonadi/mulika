
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
    /* Search Bar Styles */
    .search-filter-container {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .search-bar {
        position: relative;
        margin-bottom: 15px;
    }

    .search-input {
        width: 100%;
        padding: 12px 40px 12px 40px;
        border: 2px solid #eee;
        border-radius: 25px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .search-input:focus {
        border-color: var(--primary-color);
        outline: none;
        box-shadow: 0 0 0 3px rgba(0,0,139,0.1);
    }

    .search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
    }

    .suggestions-container {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        z-index: 1000;
        max-height: 200px;
        overflow-y: auto;
        display: none;
    }

    .suggestion-item {
        padding: 10px 15px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .suggestion-item:hover {
        background: rgba(0,0,139,0.05);
    }

    .no-suggestions {
        padding: 15px;
        text-align: center;
        color: #666;
    }

    /* Filter Buttons */
    .filter-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .filter-btn {
        padding: 8px 15px;
        border: 2px solid var(--primary-color);
        border-radius: 20px;
        background: transparent;
        color: var(--primary-color);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .filter-btn.active {
        background: var(--primary-color);
        color: white;
    }

    .filter-btn:hover {
        background: var(--primary-color);
        color: white;
    }

    /* Action Buttons */
    .stock-actions {
        display: flex;
        gap: 8px;
    }

    .action-btn {
        padding: 6px 12px;
        border-radius: 4px;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s ease;
    }

    .action-btn.view {
        background: rgba(0,0,139,0.1);
        color: var(--primary-color);
    }

    .action-btn.edit {
        background: rgba(255,165,0,0.1);
        color: #ff9800;
    }

    .action-btn.delete {
        background: rgba(255,0,0,0.1);
        color: #f44336;
    }

    .action-btn:hover {
        transform: translateY(-2px);
        filter: brightness(0.9);
    }

    /* Success Message */
    .success-popup {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 25px;
        background: #4CAF50;
        color: white;
        border-radius: 4px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        z-index: 1000;
        animation: slideIn 0.5s ease-out;
    }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .search-filter-container {
            padding: 15px;
        }

        .filter-buttons {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 10px;
        }

        .filter-btn {
            white-space: nowrap;
        }

        .stock-actions {
            flex-direction: column;
        }
    }
</style>

<script>
$(document).ready(function() {
    // Search functionality
    $('#stockSearch').on('input', function() {
        var query = $(this).val().toLowerCase();
        var suggestions = [];
        
        if (query.length > 0) {
            // Filter through stock items
            $('.stock-table tbody tr').each(function() {
                var productName = $(this).find('td:first').text().toLowerCase();
                if (productName.includes(query)) {
                    suggestions.push(productName);
                }
            });
            
            // Show suggestions
            showSuggestions(suggestions);
        } else {
            $('.suggestions-container').hide();
        }
    });

    function showSuggestions(suggestions) {
        var container = $('.suggestions-container');
        container.empty();
        
        if (suggestions.length > 0) {
            suggestions.forEach(function(suggestion) {
                container.append(
                    $('<div class="suggestion-item"></div>')
                        .text(suggestion)
                        .click(function() {
                            $('#stockSearch').val(suggestion);
                            filterTable(suggestion);
                            container.hide();
                        })
                );
            });
        } else {
            container.append(
                $('<div class="no-suggestions"></div>').text('No suggestions found')
            );
        }
        
        container.show();
    }

    // Close suggestions when clicking outside
    $(document).click(function(e) {
        if (!$(e.target).closest('.search-bar').length) {
            $('.suggestions-container').hide();
        }
    });

    // Filter buttons functionality
    $('.filter-btn').click(function() {
        $(this).toggleClass('active');
        filterTable();
    });

    function filterTable(searchQuery = '') {
        var activeFilters = $('.filter-btn.active').map(function() {
            return $(this).data('filter').toLowerCase();
        }).get();

        $('.stock-table tbody tr').each(function() {
            var row = $(this);
            var productName = row.find('td:first').text().toLowerCase();
            var quantity = parseFloat(row.find('td:nth-child(2)').text());
            
            var showRow = true;
            
            // Apply search filter
            if (searchQuery && !productName.includes(searchQuery.toLowerCase())) {
                showRow = false;
            }
            
            // Apply active filters
            if (activeFilters.includes('low-stock') && quantity >= 100) {
                showRow = false;
            }
            if (activeFilters.includes('out-of-stock') && quantity > 0) {
                showRow = false;
            }
            
            row.toggle(showRow);
        });
    }

    // Delete confirmation
    $('.delete-btn').click(function(e) {
        e.preventDefault();
        if (confirm('Are you sure you want to delete this item?')) {
            window.location.href = $(this).attr('href');
        }
    });

    // Show success message
    function showSuccessMessage(message) {
        var popup = $('<div class="success-popup"></div>').text(message);
        $('body').append(popup);
        
        setTimeout(function() {
            popup.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

    // If there's a success message in URL parameters, show it
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        showSuccessMessage(decodeURIComponent(urlParams.get('success')));
    }
});
</script>
