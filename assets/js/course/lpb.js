var courseIds = typeof selectedCourses !== 'undefined' ? selectedCourses : [];
$(document).ready(function() {
    if($('.courses-selection').length > 0 && typeof coursesData !== 'undefined') {
      $('.courses-selection').transfer({
          dataArray: coursesData,
          tabNameText: 'All ITI Courses',
          rightTabNameText: 'Selected Courses',
          callable: function (items) {
              if($('.selected-courses-table').length > 0) {
                var ids = [];
                $.each(items,function(i,item) {
                  ids.push(item.value);
                  if($('.selected-courses-table tr[data-id="' + item.value + '"]').length == 0) {
                    $('.selected-courses-table tbody').append('<tr data-id="' + item.value + '"><td class="text-center"><input type="checkbox" data-value="' + item.value + '" value="' + item.value + '"><i class="fa fa-copy text-primary ml-2 duplicate-course pointer" title="Duplicate Course" /></td>' + (courseTitles[item.value]) + '</tr>');
                    selectedCourses.push(item.value);
                  }
                });
                var removedIds = selectedCourses.filter(x => !ids.includes(x));
                $.each(removedIds,function(i,sId) {
                  if($('.selected-courses-table tr[data-id="' + sId + '"]').length > 0) {
                    $('.selected-courses-table tr[data-id="' + sId + '"]').remove();
                    const index = selectedCourses.indexOf(sId);
                    if (index > -1) {
                      selectedCourses.splice(index, 1);
                    }
                  }
                });
              }
              else {
                $.each(items,function(i,item) {
                    selectedCourses.push(item.value);
                });
              }
              $('input[name="courses"]').val(selectedCourses.join(','));
          }
      });
  }

  if($('.selected-courses-table').length > 0) {
    $('.selected-courses-table').each(function() {
      $('tbody',this).sortable({
        update: function(e,ui) {
          selectedCourses = [];
          $('.selected-courses-table tbody tr:not(.no-courses)').each(function() {
            selectedCourses.push($(this).attr('data-id'));
          });
          $('input[name="courses"]').val(selectedCourses.join(','));
        }
      });
    });
  }
});

$(document).on('click','.selected-courses-table input[type="checkbox"]',function(e) {
  var wrapper = $('.fullwidth-transfer .transfer-double-selected-list-content');
  $('input[type="checkbox"]:checked',wrapper).prop('checked',false);
  var checkboxes = $('.selected-courses-table input[type="checkbox"]:checked');
  checkboxes.each(function() {
    $('input[type="checkbox"][value="' + $(this).val() + '"]',wrapper)[0].click();
  });
});

$(document).on('click','.select-courses-table input[type="checkbox"]',function(e) {
  var wrapper = $('.fullwidth-transfer .transfer-double-list-content');
  $('input[type="checkbox"]:checked',wrapper).prop('checked',false);
  var checkboxes = $('.select-courses-table input[type="checkbox"]:checked');
  checkboxes.each(function() {
    if($('input[type="checkbox"][value="' + $(this).val() + '"]',wrapper).length > 0)
      $('input[type="checkbox"][value="' + $(this).val() + '"]',wrapper)[0].click();
  });
});

$(document).on('click','.select-courses-table .select-all-courses',function(e) {
  $('.select-courses-table .course-checkbox').prop('checked',($(this).is(':checked'))).trigger('change');
});

$(document).on('click','.duplicate-course',function(e) {
  var obj = $(this);
  var cell = obj.parents('td');
  var id = $('input',cell).attr('data-value');
  var val = $('input',cell).attr('value') + '_1';
  if(courseTitles.hasOwnProperty(id)) {
    $('.selected-courses-table tbody').append('<tr data-id="' + val + '"><td class="text-center"><input type="checkbox" data-value="' + id + '" value="' + val + '"><i class="fa fa-copy text-primary ml-2 duplicate-course pointer" title="Duplicate Course" /></td>' + courseTitles[id] + '</tr>');
    selectedCourses.push(val);
    $('input[name="courses"]').val(selectedCourses.join(','));
  }
});