<div class="position-relative">
	<?php if($email == ''): ?>
	<a href="#" class="uk-button uk-button-primary position-absolute existing-customer hero-button">Existing Customer?</a>
	<?php else: ?>
		<a href="#" class="uk-button uk-button-primary position-absolute existing-customer hero-button">View Saved Learning Path(s)</a>
	<?php endif; ?>
	<div class="et_pb_section et_pb_section_1 et_section_regular pt-0">
	    <div class="et_pb_row et_pb_row_3 pb-0">
	      <div class="et_pb_column et_pb_column_4_4 et_pb_column_4  et_pb_css_mix_blend_mode_passthrough et-last-child">
	         <div class="et_pb_module et_pb_text et_pb_text_1  et_pb_text_align_center et_pb_bg_layout_light container-fluid">
	            <div class="et_pb_text_inner">
	            	<h2>Tailored <span style="color: #569bbe; font-weight: bold;">Learning Paths</span>: Empower Your Team's Success</h2>
	               <!-- <p><span style="color: #569bbe; font-weight: bold;">Our Learning Path Builder is designed to simplify your training journey. Access curated course lists tailored to specific job roles within the crane and rigging industry. Explore each path and have the freedom to customize, delete, or add courses to precisely match your team's unique requirements. Plus, our dedicated ITI training advisors are here to support you every step of the way, ensuring a seamless learning experience.</span></p> -->
	               <h3>Build a custom learning path for your team from ITI's vast library of courses</h3>
	               <div class="row align-items-center w-75 mx-auto my-2">
	               		<div class="col-md-6">
	               			<p class="fw-bold text-start">Fully customize a complete learning path designed specifically for your industry, your operations, and your team.<br/>Curate the modalities, curriculum, and learning objectives to fit your needs.</p>
	               		</div>
	               		<div class="col-md-6">
							<div class="et_pb_column_5 et_pb_css_mix_blend_mode_passthrough">
								<div class="et_pb_module et_pb_image et_pb_image_1 et_pb_image_sticky">
									<span class="et_pb_image_wrap">
										<img style="width:100%;" alt="" src="<?php echo HTTP_IMAGE . 'default.jpg'; ?>">
									</span>
								</div>
								<div class="et_pb_button_module_wrapper et_pb_button_1_wrapper et_pb_button_alignment_center et_pb_module my-2" style="margin-bottom: 10px !important;">
									<a class="et_pb_button et_pb_button_1 et_pb_bg_layout_light custom-cell-link" href="#" data-id="">START BUILDING</a>
								</div>
							</div>
	               			<div style="border: 2px solid #ccc;padding: 25px;border-radius: 10px;display: none;">
					            <div class="et_pb_promo_description">
					               <div>
					                  <p>Fully customize a complete learning path designed specifically for your industry, your operations, and your team. Curate the modalities, curriculum, and learning objectives to fit your needs.</p>
					               </div>
					            </div>
						         <div class="et_pb_button_module_wrapper et_pb_button_1_wrapper et_pb_button_alignment_center et_pb_module mb-1" style="margin-bottom: 0 !important;">
						            <a class="et_pb_button et_pb_button_1 et_pb_bg_layout_light custom-cell-link" href="#" data-id="">ADD COURSES</a>
					         	</div>
			            	</div>	
	               		</div>
	               </div>
	               	<h4>-----------OR-----------</h4>
    				<h3>Start with a specific job learning path below</h3>
            	</div>
	         </div>
	      </div>
	   </div>
	   <div class="container-fluid">
		   	<div class="mtx-explore-trainings-filters et_pb_row pt-0">
				<?php if(!empty($aTypes)): ?>
					<ul class="store-tags collapsed uk-clearfix">
						<?php foreach($aTypes as $typeId => $type): ?>
							<li class="tag">
					            <a href="#" class="uk-button uk-button-secondary job-title-category mt-2" data-id="<?php echo $typeId; ?>" role="button" aria-pressed="false"><?php echo $type['title'] . ' (' . $type['count'] . ')'; ?>
					            </a>
				          	</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		   <div class="row et_pb_row et_pb_equal_columns" style="margin: 0 auto;">
		   		<?php foreach ($aTitles as $i => $aTitle): ?>
					<div class="col-md-4 mb-4 course-wrapper" data-type="<?php echo $aTitle['category_ids']; ?>">
						<div class="et_pb_column_5  et_pb_css_mix_blend_mode_passthrough">
				         	<div class="et_pb_module et_pb_image et_pb_image_1 et_pb_image_sticky">
					            <span class="et_pb_image_wrap ">
					               <img style="width:100%;height: 200px;object-fit: cover;" alt="" title="<?php echo $aTitle['title']; ?>" src="<?php echo ($aTitle['image'] != '' && file_exists(DIR_FILES . '/job_titles/' . $aTitle['image']) ? HTTP_FILES . '/job_titles/' . $aTitle['image'] : HTTP_IMAGE . 'default.webp'); ?>">
					            </span>
					         </div>
					         <div class="et_pb_module et_pb_cta_0 et_pb_promo  et_pb_text_align_center et_pb_bg_layout_light">
					            <div class="et_pb_promo_description">
					               <h2 class="et_pb_module_header"><?php echo $aTitle['title']; ?></h2>
					               <div>
					                  <p style="max-height: 135px;overflow: hidden;text-overflow: ellipsis;"><?php echo $aTitle['description']; ?></p>
					               </div>
					            </div>
					         </div>
					         <div class="et_pb_button_module_wrapper et_pb_button_1_wrapper et_pb_button_alignment_center et_pb_module mb-2">
					            <a class="et_pb_button et_pb_button_1 et_pb_bg_layout_light cell-link" href="#" data-id="<?php echo $aTitle['id']; ?>">LEARN MORE</a>
				         	</div>
			      		</div>
					</div>	
		   		<?php endforeach; ?>
		   </div>
		</div>
	</div>
</div>