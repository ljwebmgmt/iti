$(document).ready(function() {
  $('.customer-list .card-body').html('<div class="text-center"><i class="fa fa-spinner fa-3x fa-spin fa-fw"></i><span class="sr-only">Loading...</span></div>');
  setTimeout(function() {
    $('.customer-filter-form button[type="submit"]').trigger('click');
  },1000);
});

$(document).on('click','.customer-filter-form button[type="submit"]', function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form');
    $('.alert').remove();
    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serializeArray(),
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-text',obj.text());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
          $('.customer-list .card-body').html('<div class="text-center"><i class="fa fa-spinner fa-3x fa-spin fa-fw"></i><span class="sr-only">Loading...</span></div>');
        },
        success: function(res) {
          if(res.hasOwnProperty('error') && res.error != '') {
            form.before('<div class="alert alert-danger">' + res.error + '</div>');
            setTimeout(function() {
              $('.alert.alert-danger').fadeOut(400, function() { $(this).remove(); });
            },3000);
            return;
          }
          $('.customer-list .card-body').html(res.html);
          $('.customer-list .card-body table.table').dataTable({
            'dom':  "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                "<'table-responsive'tr>" +
                "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            'pageLength': 25
          });
          setFilterTags();
        },
        complete: function() {
          obj.attr('disabled', false).html(obj.attr('data-text'));
        }
    });
    return false;
});