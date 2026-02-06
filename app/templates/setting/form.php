<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary">Site Configuration</h6>
        </div>
        <div class="card-body">
            <form>
                <?php foreach($settings as $group => $props): ?>
                    <fieldset>
                        <legend><?php echo ucwords(str_replace('_', ' ', $group)); ?></legend>
                        <div class="form-row">
                            <?php foreach($props as $key => $value): 
                                $name = 'settings[' . $group . '][' . $key . ']';
                            ?>
                                <div class="form-group col-md-6">
                                    <label for="<?php echo $key; ?>"><?php echo ucwords(str_replace('_', ' ', $key)); ?>: </label>
                                    <?php if(substr($key, 0,3) == 'is_'): 
                                        echo CHtml::dropDownList($name,$value,array(1 => 'Yes',0 => 'No'), array('class' => 'form-control'));
                                    elseif($key == 'job_title_default_publisher'):
                                         echo CHtml::dropDownList($name,$value,$aPublisher, array('class' => 'form-control chosen-select','prompt' => ''));
                                    elseif(strpos($key, '_text') !== FALSE): ?>
                                        <textarea class="form-control wysihtml" name="<?php echo $name; ?>" id="<?php echo $key; ?>"><?php echo $value; ?></textarea>
                                    <?php else: ?>
                                        <input type="text" class="form-control" name="<?php echo $name; ?>" id="<?php echo $key; ?>" value="<?php echo $value; ?>" />
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <hr/>
                    </fieldset>
                <?php endforeach; ?>
                <div class="form-row">
                    <div class="form-group col-md-12">
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
            </form>
        </div>
    </div>
</div>