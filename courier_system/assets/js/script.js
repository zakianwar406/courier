// Custom JavaScript for Courier Management System

$(document).ready(function() {
    // Initialize DataTables
    if ($('.data-table').length) {
        $('.data-table').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search..."
            }
        });
    }
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Confirm delete actions
    $('.confirm-delete').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });
    
    // Calculate total amount in shipment form
    $('#package_weight, #courier_type_id').on('change', function() {
        calculateCharges();
    });
    
    // Print functionality
    $('.btn-print').on('click', function() {
        window.print();
    });
    
    // Form validation
    $('form').on('submit', function() {
        let valid = true;
        $(this).find('[required]').each(function() {
            if ($(this).val() === '') {
                $(this).addClass('is-invalid');
                valid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        return valid;
    });
    
    // Remove validation class on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
});

// Calculate freight and total charges
function calculateCharges() {
    let weight = parseFloat($('#package_weight').val()) || 0;
    let typeId = $('#courier_type_id').val();
    
    if (weight > 0 && typeId) {
        $.ajax({
            url: 'ajax_calculate_charges.php',
            method: 'POST',
            data: {
                weight: weight,
                type_id: typeId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#freight_charges').val(response.freight_charges.toFixed(2));
                    $('#packing_charges').val(response.packing_charges.toFixed(2));
                    $('#insurance_charges').val(response.insurance_charges.toFixed(2));
                    $('#tax_amount').val(response.tax_amount.toFixed(2));
                    $('#total_amount').val(response.total_amount.toFixed(2));
                }
            }
        });
    }
}

// Update shipment status modal
function updateStatus(shipmentId) {
    $('#shipmentId').val(shipmentId);
    $('#updateStatusModal').modal('show');
}

// Send email notification
function sendNotification(shipmentId, type) {
    if (confirm('Are you sure you want to send email notification?')) {
        $.ajax({
            url: 'ajax_send_email.php',
            method: 'POST',
            data: {
                shipment_id: shipmentId,
                notification_type: type
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Email sent successfully!');
                } else {
                    alert('Failed to send email: ' + response.message);
                }
            },
            error: function() {
                alert('An error occurred while sending email.');
            }
        });
    }
}

// Download report
function downloadReport(type, format) {
    let startDate = $('#start_date').val();
    let endDate = $('#end_date').val();
    let city = $('#filter_city').val();
    
    let url = 'download_report.php?type=' + type + '&format=' + format;
    
    if (startDate) url += '&start_date=' + startDate;
    if (endDate) url += '&end_date=' + endDate;
    if (city) url += '&city=' + city;
    
    window.open(url, '_blank');
}

// Real-time tracking search
let trackingTimeout;
$('#consignment_search').on('keyup', function() {
    clearTimeout(trackingTimeout);
    let query = $(this).val();
    
    if (query.length >= 3) {
        trackingTimeout = setTimeout(function() {
            searchConsignment(query);
        }, 500);
    }
});

function searchConsignment(query) {
    $.ajax({
        url: 'ajax_search_consignment.php',
        method: 'POST',
        data: { query: query },
        dataType: 'json',
        success: function(response) {
            // Display search results
            $('#search_results').html(response.html);
        }
    });
}

// Copy to clipboard
function copyToClipboard(text) {
    let temp = $('<input>');
    $('body').append(temp);
    temp.val(text).select();
    document.execCommand('copy');
    temp.remove();
    
    // Show tooltip or alert
    alert('Copied to clipboard: ' + text);
}

// Format currency
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// Show loading spinner
function showLoader() {
    $('.spinner-overlay').addClass('active');
}

function hideLoader() {
    $('.spinner-overlay').removeClass('active');
}

// Export table to Excel (client-side)
function exportTableToExcel(tableId, filename) {
    let table = document.getElementById(tableId);
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    
    let downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);
    downloadLink.href = url;
    downloadLink.download = filename + '.xls';
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
