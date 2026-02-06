var selectedCourses = typeof selectedCourseIds !== 'undefined' ? selectedCourseIds : [];
$(function() {
    if($('.selected-courses-table').length > 0)
    	setSortable($('.selected-courses-table'));
    if($('.iframe').length > 0) {
    	window.parent.postMessage('height_' + $('body').height(),'*');
    	let myObserver = new ResizeObserver(entries => {
	    	window.parent.postMessage('height_' + $('body').height(),'*');
		});
		myObserver.observe($('body')[0]);
    }
});

function setSortable(ele) {
	$('tbody',ele).sortable({
		update: function(e,ui) {
			selectedCourses = [];
			$('.selected-courses-table tbody tr:not(.no-courses)').each(function() {
				selectedCourses.push($(this).attr('data-id'));
			});
		}
	});
}

$(document).on('click','.select-all-courses',function(e) {
	$('.course-checkbox').prop('checked',($(this).is(':checked'))).trigger('change');
});

$(document).on('change','.course-checkbox',function(e) {
	var obj = $(this);
	var courseId = obj.val();
	var wrapper = obj.parents('.job-title-wrapper');
	var bChecked = obj.is(':checked');
	var table = $('.selected-courses-table',wrapper);
	var courseRow = $('tbody tr[data-id="' + courseId + '"]:first-child',table);
	if(bChecked) {
		var row = obj.parents('tr').clone();
		$('td:nth-child(1)',row).html('<i class="fa fa-arrows-alt text-primary"></i>').addClass('align-middle');
		row.append('<td class="text-center align-middle"><i class="fa fa-copy text-primary mr-2 duplicate-course pointer" title="Duplicate Course" /><button class="btn text-default p-0 remove-selected-course" title="Remove Course"><i class="fa fa-trash"></i></button></td>');
		$('tbody',table).append(row);
		row.attr('data-id',courseId).attr('class','sortable bg-light');
		$('tbody tr.no-courses',table).addClass('hide');
		selectedCourses.push(courseId);
        obj.parents('tr').fadeOut('slow');
	}
	else {
		if(courseRow.length > 0)
			courseRow.remove();
		if($('tbody tr:not(.no-courses)',table).length == 0)
			$('tbody tr.no-courses',table).removeClass('hide');
		const index = selectedCourses.indexOf(courseId);
		if (index > -1)
		  selectedCourses.splice(index, 1);
	}
});

$(document).on('click','.remove-selected-course',function(e) {
	e.preventDefault();
	var obj = $(this);
	if(!window.confirm('Are you sure you want to remove this course?'))
		return false;
	var wrapper = obj.parents('.job-title-wrapper');
	var row = obj.parents('tr');
	var courseId = row.attr('data-id');
	row.remove();
	const index = selectedCourses.indexOf(courseId);
	if (index > -1)
	  selectedCourses.splice(index, 1);
});

$(document).on('click','form.course-lpb-form button.btn-submit-courses', function(e) {
    e.preventDefault();
    var obj = $(this);
    var form = obj.parents('form');
    var bError = false;
    $('.job-title-wrapper').each(function() {
    	var jobTitle = $('input[name="job_title"]').val() != '' ? $('input[name="job_title"]').val() : $('input[name="other_job_title"]').val();
    	if(jobTitle == '') {
    		$('.actions-row').before('<div class="alert alert-danger">Job Title not entered</div>');
    		bError = true;
    	}
    	else if(selectedCourses.length == 0) {
    		$('.actions-row').before('<div class="alert alert-danger">No courses selected yet</div>');
    		bError = true;
    	}
    });
    if(bError) {
    	setTimeout(function() { $('.alert.alert-danger').remove(); }, 5000);
    	return false;
    }
    var data = form.serializeArray();
    data.push({name: 'courses', value: JSON.stringify(selectedCourses)});
    if(obj.hasClass('add-another-job-title'))
    	data.push({name: 'add-another',value: true });
    $.ajax({
        url: baseUrl + 'course/lpb/select',
        type: 'POST',
        data: data,
        dataType: 'json',
        beforeSend: function() {
          obj.attr('data-text',obj.text());
          obj.html('<i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span>').attr('disabled',true);
        },
        success: function(res) {
			if(res.hasOwnProperty('error') && res.error != '') {
				$('.actions-row').before('<div class="alert alert-danger">' + res.error + '</div>');
				setTimeout(function() {
				  	$('.alert.alert-danger').fadeOut(400, function() { 
				  		$(this).remove();
				 	});
				  },5000);
				return;
			}
      		$('.actions-row').before('<div class="alert alert-success persistent-alert">' + res.success + '</div>');
      		if(obj.hasClass('add-another-job-title') && res.hasOwnProperty('submission_id')) {
      			selectedCourses = [];
      			$('.filter-badges').html('');
      			setTimeout(function() {
				  	$('.alert.alert-success').fadeOut(400, function() { 
				  		$(this).remove();
				 	});
				},5000);
      			form.append('<input type="hidden" name="submission_id" value="' + res.submission_id + '" />');
      			$('.form-control:not([aria-controls="dataTable"])',form).each(function() {
					$(this).val('').trigger('change');
					if($(this).hasClass('chosen-select'))
						$(this).trigger('chosen:updated');
				});
				$('input[type="checkbox"]',form).prop('checked',false);
				$('.selected-courses-table tbody').html('<tr class="no-courses"><th class="text-center" colspan="5">No Courses selected yet</th></tr>');
				if(res.hasOwnProperty('summary'))
					$('.submission-summary').html(res.summary).removeClass('hide');
				$('input[type="hidden"][name="job_title"],.custom-job-title-wrapper').remove();
				$('.another-job-title-wrapper').removeClass('hide');
				$('.another-job-title-wrapper select.chosen-select').chosen();
				$('.another-job-title-wrapper [data-name]').each(function() {
					$(this).attr('name',$(this).attr('data-name'));
					$(this).removeAttr('data-name');
				});
      		}
      		else {
      			setTimeout(function() {
				  	$('.alert.alert-success').fadeOut(400, function() { 
				  		$(this).remove();
				  		window.parent.location.href = 'https://learningpathbuilder.iti.com/#/enroll/existing';
				 	});
			  	},5000);
			  	return;
      		}
        },
        complete: function() {
          obj.attr('disabled', false).html(obj.attr('data-text'));
        }
    });
    return false;
});

$(document).on('change','select[name="job_title"]',function(e) {
	if($(this).val() == '')
		return;
	$.ajax({
		url: baseUrl + 'course/lpb/title/' + $(this).val(),
		dataType: 'json',
		beforeSend: function() {
			$('.selected-courses-wrapper .courses-table-wrapper').html('<div class="text-center spinner-wrapper"><i class="fa fa-spinner fa-spin fa-fw"></i><span class="sr-only">Loading...</span></div>');
		},
		success: function(res) {
			$('.selected-courses-wrapper .courses-table-wrapper').html(res.html);
			selectedCourses = res.courseIds;
			setSortable($('.selected-courses-table'));
	    	if($('.btn-add-filter').length > 0)
        		$('.btn-add-filter').trigger('click');
		},
		complete: function() {
			$('.spinner-wrapper').remove();
		}
	});
});

$(document).on('click','.btn-trigger-submission',function(e) {
	e.preventDefault();
	$('html,body').animate({scrollTop: $('.btn-submit-courses').offet().top });
	$('.btn-submit-courses:not(.add-another-job-title)').trigger('click');
	return false;
});

$(document).on('shown.bs.collapse','.accordion .card',function(e) {
	$('.fa-chevron-down',this).removeClass('fa-chevron-down').addClass('fa-chevron-up');
	if($('.iframe').length == 0)
		return;
	window.parent.postMessage('scroll_top_' + $(this).offset().top,'*');
});

$(document).on('hidden.bs.collapse','.accordion .card',function(e) {
	$('.fa-chevron-up',this).removeClass('fa-chevron-up').addClass('fa-chevron-down');
});

$(document).on('click','.duplicate-course',function(e) {
  	var obj = $(this);
  	var wrapper = obj.parents('.job-title-wrapper');
	var table = $('.selected-courses-table',wrapper);
  	var row = obj.parents('tr').clone();
	$('tbody',table).append(row);
	selectedCourses.push(row.attr('data-id'));
});