<?php
  $app = \Slim\Slim::getInstance();
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        * {
            font-family: Arial, sans-serif;
        }
        footer {
            position: fixed; 
            bottom: -40px; 
            left: 0px; 
            right: 0px;
            height: 30px; 
            color: #6988B7;
            text-align: right;
            line-height: 18px;
            border-top: 2px solid #15BAAF;
            font-size: 12px;
        }
        .bg-light { background-color: #F5F8FA; }
        .bg-secondary { background-color: #E4E6EF; }
        .align-middle { vertical-align: middle; }
        .text-center { text-align: center; }
        .text-start { text-align: left; }
        .text-end { text-align: right; }
        thead tr th { border-color: #D3D2D2; }
        thead tr th:first-child { border-left-color: #292929; }
        thead tr th:last-child { border-right-color: #292929; }
        .page-break-avoid { page-break-inside: avoid; }
        .rotate { height: 125px;text-align: center; }
        .rotate .vertical { -webkit-transform:rotate(-90deg);
    -moz-transform:rotate(-90deg);
    -o-transform: rotate(-90deg);
    margin-left: -50px;
    margin-right: -50px; }
    </style>
</head>
<body>
    <table border="0" style="width: 100%;table-layout: fixed;font-size: 14px;">
        <tr>
            <td style="text-align: left;">
                <strong>Email: </strong><?php echo $app->siteConfig->get('company_information','email'); ?><br/>
                <strong>Phone: </strong><?php echo $app->siteConfig->get('company_information','phone'); ?><br/>
                <strong>Website: </strong><a href="https://learningpathbuilder.iti.com/">https://learningpathbuilder.iti.com/</a>
            </td>
            <td style="text-align: right;">
                <img border="0" src="<?php echo HTTP_IMAGE . 'logo.png'; ?>" style="outline: none;text-decoration: none;-ms-interpolation-mode: bicubic;clear: both;display: inline-block !important;border: none;height: auto;float: right;width: 100%;max-width: 300px;" width="300" />
            </td>
        </tr>
        <tr style="height: 50px;"><td colspan="2">&nbsp;</td></tr>
        <tr>
            <td colspan="2">
                <strong>Learning Path Consolidated Report</strong> for <?php echo $customer['company_name']; ?><br/>
                <strong>Job Titles:</strong> <?php echo $sTitles; ?><br/>
                <strong>Submitted On: </strong><?php echo date('m/d/Y h:i A',strtotime($submission['submitted_on'])); ?><br/>
            </td>
        </tr>
        <tr><td colspan="2">&nbsp;</td></tr>
    </table>
    <table style="width: 100%;border-collapse: collapse;font-size: 10px;table-layout:fixed;" border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr style="background-color: #181C32;color: #fff;">
                <th class="text-center" style="width: 20%;">Image</th>
                <th style="width: 40%;">Title</th>
                <th class="text-center">Publisher</th>
                <th class="text-center">Course Type</th>
                <th class="text-center">Category</th>
                <th class="text-center">Duration (mins.)</th>
            </tr>
        </thead>
        <tbody>
            <?php $aCourseTypes = [];
            foreach ($aCourses as $jobTitle => $courses): ?>
                <tr style="background-color: #181C32;color: #fff;border-color: #181C32;"><th colspan="6"><?php echo $jobTitle; ?></th></tr> 
                <?php foreach($courses as $course):
                    if(!isset($aCourseTypes[$course['course_type']]))
                        $aCourseTypes[$course['course_type']] = 0;
                    $fields = explode(',', $course['fields']);
                    $meta = [];
                    foreach ($fields as $field) {
                        $parts = explode(':', $field);
                        if(count($parts) < 2)
                            continue;
                        $meta[$parts[0]] = $parts[1];
                    }
                ?>
                    <tr>
                        <td>
                            <?php if($course['image'] != ''): ?>
                                <img src="<?php echo $course['image']; ?>" style="width:100%;height:auto;" />
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $course['title']; ?>
                            <?php if($course['description'] != ''): ?>
                                <div><small style="font-style: italic;"><?php echo $course['description']; ?></small></div>
                            <?php endif; ?>  
                        </td>
                        <td class="text-center"><?php echo $course['publisher']; ?></td>
                        <td class="text-center"><?php echo $course['course_type']; ?></td>
                        <?php foreach(['category','duration'] as $metaField): 
                            if($metaField == 'duration')
                                $aCourseTypes[$course['course_type']] += isset($meta[$metaFields['duration']]) ? intval($meta[$metaFields['duration']]) : 0;
                        ?>
                            <td class="text-center"><?php echo (isset($meta[$metaFields[$metaField]]) ? $meta[$metaFields[$metaField]] : ''); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach;
            endforeach; ?>
        </tbody>
    </table>
    <p style="margin-top: 20px;">
        <strong>Training Modalities in this Learning Path: </strong><?php echo count($aCourseTypes); ?> (<?php echo implode(', ', array_keys($aCourseTypes)); ?>)
        <br/><br/>
        <strong>Total Training Time Per Team Member: </strong>
        <?php 
            $totalDuration = 0;
            $spans = [];
            foreach($aCourseTypes as $courseType => $duration) {
                $totalDuration += $duration;
                $spans[] = '<span>' . $courseType . ' Work: ' . number_format(($duration / 60),1) . ' Hour(s)</span>';
            }
        ?>
        <?php echo implode(' | ', $spans); ?>
        <br/><br/><span><strong>Total Hours: </strong><?php echo number_format(($totalDuration / 60),1); ?> Hours</span>
    </p>
    <footer>Generated by <?php echo $app->siteConfig->get('company_information','name'); ?></footer>
</body>
</html>