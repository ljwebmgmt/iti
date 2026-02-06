<form class="form reload-form">
    <div class="table-responsive horizontal-scroll-except-first-column bg-primary mb-0">
        <table class="table table-bordered table-sm xml-generator-table mb-0" width="100%" cellspacing="0">
            <thead>
                <tr>
                    <th class="bg-primary text-white border-0">Course Types</th>
                    <?php 
                    $headerHtml = '';
                    $totalCols = 0;
                    foreach($aCourseTypes as $courseId => $courseType): 
                        $scenarios = isset($aScenarios[$courseType]) ? $aScenarios[$courseType] : [];
                        $totalCols += count($scenarios);
                        if(empty($scenarios))
                            continue;
                        foreach ($scenarios as $scenarioId => $scenario) {
                            $imagePart = '<img src=\'' . (file_exists(__DIRNAME__ . '/assets/img/simulator/' . $scenario['image_path']) ? HTTP_IMAGE . '/simulator/' . $scenario['image_path'] : 'https://placehold.co/275.png') . '\' class=\'popover-image\' />';
                            $popoverHtml = '<div class=\'row\'><div class=\'col-md-12\'><span class=\'close\' id=\'' . $scenario['id'] . '\'>&times;</span></div><div class=\'col-md-7\'><h5 class=\'text-primary fw-bold\'>' . $scenario['scenario_name'] . '</h5><br/><b>Optimum Time: </b>' . $scenario['optimum_time'] . '<br/><br/><b>Difficulty: </b>' . $scenario['difficulty'] . '<br/><br/><b>Learning Objectives: </b>' . str_replace(["'",'"'], "\'", $scenario['learning_objective_description']) . '<br/><br/><b>Description: </b>' . str_replace(["'",'"'], "\'", $scenario['description']) . '</div><div class=\'col-md-5\'>' . $imagePart . '</div></div>';
                            $headerHtml .= '<th class="vertical border-left-0" style="background-color:' . $aCourseColors[$courseId] . '"><div class="vertical text-white">' . $scenario['scenario_name'] . '</div><i class="fa fa-info-circle text-danger fw-bold scenario-popover" data-content="' . $popoverHtml . '" data-html="true" data-id="' . $scenario['id'] . '"></i></th>';
                        }
                    ?>
                        <th class="text-center text-white border-0" colspan="<?php echo count($scenarios); ?>" style="background-color: <?php echo $aCourseColors[$courseId]; ?>"><?php echo $courseType; ?></th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th class="bg-primary text-white border-right-0" style="height: 200px;line-height: 25;">Crane</th>
                    <?php echo $headerHtml; ?> 
                </tr>
            </thead>
            <tbody>
                <?php $chapters = explode(',', $params['chapters']);
                foreach($chapters as $chapter):
                    $chapter = ucfirst(trim($chapter));
                    if($chapter == '')
                        continue;
                ?>
                    <tr>
                        <td class="bg-secondary text-white border-right-0"><b><?php echo $chapter; ?></b></td>
                        <?php foreach ($aCourseTypes as $courseType): ?>
                            <?php foreach($aScenarios[$courseType] as $scenarioId => $aScenario): ?>
                                <td class="text-center bg-light"><input type="checkbox" data-name="scenarios[<?php echo $chapter; ?>]" value="<?php echo $scenarioId; ?>" class="scenario-select" /></td>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tr>
                <?php foreach($aCranes as $craneSlug => $crane): ?>
                        <tr>
                            <td class="bg-primary text-white border-right-0"><b><?php echo $crane; ?></b></td>
                            <?php 
                            foreach($aCourseTypes as $courseType):
                            foreach($aScenarios[$courseType] as $scenarioId => $aScenario): 
                                $cranes = explode(',', $aScenario['cranes']);
                            ?>
                                <td class="text-center bg-white">
                                    <?php echo (in_array($craneSlug, $cranes) ? '<i class="fas fa-check text-success"></i><input type="checkbox" name="scenarios[' . $chapter . '][' . $craneSlug . '][]" value="' . $scenarioId. '" class="hide" />' : ''); ?>        
                                </td>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach;
                endforeach; ?>
            </tbody>
      </table>
    </div>
    <input type="hidden" name="course_name" value="<?php echo $params['course_name']; ?>" />
    <button type="submit" class="btn btn-primary btn-lg mt-4">Generate XML</button>
</form>