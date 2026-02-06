<p>Hello,</p>
<p>A new submission has been made on the Learning Path Builder portal, submission details are given below</p>
<p>
    <?php $sections = [['label' => 'Customer Details','fields' => ['full_name' => 'Name','company_name' => 'Company','phone_number' => 'Phone','email' => 'Email','industry' => 'Industry']],['label' => 'Submission Details', 'fields' => ['training' => 'Preferred Training Type','job_titles' => 'Job Functions','courses' => 'Selected Courses']]]; ?>
    <?php foreach($sections as $section): ?>
      <strong><?php echo $section['label']; ?>: </strong><br/>
      <?php foreach ($section['fields'] as $field => $label): ?>
        <?php if($field != 'courses'): ?>
          <span><?php echo $label; ?>: </span><?php echo (isset(${$field}) ? ${$field} : ''); ?><br/>
        <?php elseif(isset($courses) && !empty($courses)): ?>
          <span><?php echo $label; ?>: </span><br/>
          <table style="width: 100%;border-collapse: collapse;" border="1" cellpadding="5">
          	<thead>
          		<tr>
                <th>Job Title</th>
          			<th>Title</th>
          			<th>Course Type</th>
                <th>Description</th>
          		</tr>
          	</thead>
          	<tbody>
          		<?php foreach($courses as $course): ?>
          			<tr>
          				<td><?php echo $course['job_title']; ?></td>
                  <td><?php echo $course['title']; ?></td>
                  <td><?php echo $course['course_type']; ?></td>
          				<td><?php echo $course['description']; ?></td>
          			</tr>
      			<?php endforeach; ?>
          	</tbody>
          </table>
          <br/>
        <?php endif; ?>
      <?php endforeach; ?>
      <br/>
    <?php endforeach; ?>
</p>
<p>You can view this submission by <a href="<?php echo HTTP_MAIN_SERVER; ?>lpb/submission/<?php echo $submission_id; ?>">clicking here</a>.</p>
<div style="border-bottom: 1px solid #eeeeee; margin: 15px 0"></div>
<div style="padding-bottom: 10px; word-wrap: break-all;">
  {FOOTER}
</div>