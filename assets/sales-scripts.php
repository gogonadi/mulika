
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Sales search functionality
    $('#salesSearch').on('input', function() {
        var searchText = $(this).val().toLowerCase();
        
        $('.sales-table tbody tr').each(function() {
            var row = $(this);
            var orderID = row.find('td:nth-child(2)').text().toLowerCase();
            var buyer = row.find('td:nth-child(3)').text().toLowerCase();
            var product = row.find('td:nth-child(4)').text().toLowerCase();
            
            if (orderID.includes(searchText) || 
                buyer.includes(searchText) || 
                product.includes(searchText)) {
                row.show();
            } else {
                row.hide();
            }
        });
    });

    // Sort functionality
    $('#sortFilter').change(function() {
        var sortBy = $(this).val();
        var rows = $('.sales-table tbody tr').get();
        
        rows.sort(function(a, b) {
            var keyA, keyB;
            
            switch(sortBy) {
                case 'date_desc':
                case 'date_asc':
                    keyA = new Date($(a).find('td:first').text()).getTime();
                    keyB = new Date($(b).find('td:first').text()).getTime();
                    break;
                case 'amount_desc':
                case 'amount_asc':
                    keyA = parseFloat($(a).find('td:last').text().replace('$', ''));
                    keyB = parseFloat($(b).find('td:last').text().replace('$', ''));
                    break;
            }
            
            if (sortBy.endsWith('desc')) {
                return keyB - keyA;
            } else {
                return keyA - keyB;
            }
        });
        
        $.each(rows, function(index, row) {
            $('.sales-table tbody').append(row);
        });
    });

    // Auto-submit date filter on change
    $('input[type="date"]').change(function() {
        if ($('input[name="start_date"]').val() && $('input[name="end_date"]').val()) {
            $(this).closest('form').submit();
        }
    });
});
</script>
