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
        .rotate .vertical { -webkit-transform:rotate(-90deg);-moz-transform:rotate(-90deg);-o-transform: rotate(-90deg);margin-left: -50px;margin-right: -50px; }
        .rotate .tilted { -webkit-transform:rotate(-45deg);-moz-transform:rotate(-45deg);-o-transform: rotate(-45deg);margin-left: -25px;margin-right: -25px; }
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
                <strong>Learning Path Summary Report</strong> for <?php echo $customer['company_name']; ?><br/>
                <strong>Job Titles:</strong> <?php echo $sTitles; ?><br/>
                <strong>Submitted On: </strong><?php echo date('m/d/Y h:i A',strtotime($submission['submitted_on'])); ?><br/>
            </td>
        </tr>
        <tr><td colspan="2">&nbsp;</td></tr>
    </table>
    <table style="width: 100%;border-collapse: collapse;font-size: 10px;table-layout:fixed;" border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr style="background-color: #181C32;color: #fff;">
                <th class="rotate" style="width: 10%"><div class="vertical">Course</div></th>
                <th style="width: 7.5%;" class="rotate"><div class="vertical">Publisher</div></th>
                <th style="width: 7.5%;" class="rotate"><div class="vertical">Category</div></th>
                <th class="rotate" style="width: 5%;"><div class="vertical">Duration (mins)</div></th>
                <?php $width = round(70 / count($jobTitles));
                foreach($jobTitles as $i => $title): ?>
                    <th style="width:<?php echo $width; ?>%;" class="rotate"><div class="tilted"><?php echo $title; ?></div></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php $aCourseTypes = [];
            foreach ($courses as $course): 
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
                $associations = $course['associations'] != '' ? explode(',', $course['associations']) : [];
            ?>
                <tr>
                    <td><?php echo $course['title'] . '<br/><small><i>' . $course['course_type'] . '</i></small>'; ?></td>
                    <td style="text-align: center;"><?php echo $course['publisher']; ?></td>
                    <?php foreach(['category','duration'] as $metaField): 
                        if($metaField == 'duration')
                            $aCourseTypes[$course['course_type']] += isset($meta[$metaFields['duration']]) ? intval($meta[$metaFields['duration']]) : 0;
                    ?>
                        <td class="text-center"><?php echo (isset($meta[$metaFields[$metaField]]) ? $meta[$metaFields[$metaField]] : ''); ?></td>
                    <?php endforeach; ?>
                    <?php foreach($jobTitles as $i => $title): ?>
                        <th style="text-align: center;"><?php echo (in_array($i, $associations) ? 'x' : ''); ?></th>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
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