<div id="page-wrapper" class="page-content-wrapper">
   <main id="main-content" class="page-content">
      <div class="page-content-layout">
         <div class="back-link-wrapper uk-clearfix outstretched">
            <div class="uk-container uk-container-center">
              <a href="/" class="back-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
                </svg>
                Back
              </a>          
            </div>
         </div>
         <section class="mtx-section mtx-course-content-section" style="min-height: auto;">
            <div class="uk-container uk-container-center">
               <div class="uk-grid">
                  <div class="uk-width-medium-2-3">
                     <div id="mtx-course-actions" class="uk-flex uk-flex-wrap uk-flex-right" dir="ltr"></div>
                     <div class="nei-container course-loaded-processed" dir="ltr">
                        <div class="nei-wrapper nei-mode-view">
                           <div class="nei-column">
                              <section class="nei-section">
                                 <div class="nei-widget nei-widget-title" data-id="73259" data-type="title">
                                    <h1 class="title"><?php echo $title['title']; ?></h1>
                                 </div>
                                 <div class="nei-widget nei-widget-text nei-widget-changed mt-0">
                                    <div class="text-widget-content" style="white-space: normal;">
                                       <p><?php echo ($title['long_description'] != '' ? $title['long_description'] : $title['description']); ?></p>
                                    </div>
                                 </div>
                                 <div>
                                  <a href="#" class="uk-button uk-button-primary catalog-enroll-now uk-display-mobile-block" data-id="<?php echo $title['id']; ?>">Download or Customize Report</a>
                                  <a href="https://www.iti.com/learning-path-builder/setup-a-call" class="uk-button uk-button-primary uk-display-mobile-block external-link">Schedule 1-1 with Training Advisor</a>
                                 </div>
                                 <br/>
                                 <div class="nei-widget training-path-widget nei-widget-training_path">
                                    <h2 class="widget-title">
                                      Courses & Learning Experiences
                                    </h2>
                                    <ul class="mtx-list mtx-learning-path-items">
                                        <?php foreach($courses as $course): ?>
                                          <li class="mtx-list-item mtx-learning-path-item mtx-actions-processed">
                                            <div class="item-content uk-flex">
                                               <div class="thumbnail uk-position-relative">
                                                  <div class="mtx-thumb">
                                                     <div class="mtx-thumb-image">
                                                        <img class="b-lazy b-error" src="<?php echo ($course['image'] != '' ? $course['image'] : HTTP_IMAGE . 'default.webp'); ?>" style="object-fit: cover;" alt="">
                                                     </div>
                                                  </div>
                                               </div>
                                               <div class="uk-flex-item-auto">
                                                  <h3 class="title"><?php echo $course['title']; ?></h3>
                                                  <span class="meta uk-margin-small-top"><?php echo $course['course_type']; ?></span>
                                                  <div class="description uk-margin-small-top">
                                                     <p><?php echo $course['description']; ?></p>
                                                  </div>
                                               </div>
                                            </div>
                                          </li>
                                        <?php endforeach; ?>
                                    </ul>
                                 </div>
                              </section>
                              <section class="nei-section"></section>
                              <section class="nei-section"></section>
                              <section class="nei-section"></section>
                              <section class="nei-section"></section>
                           </div>
                        </div>
                     </div>
                  </div>
                  <div class="uk-width-medium-1-3">
                     <div class="mtx-widget enroll-info-block enroll-widget-processed" role="region" aria-label="Activity information">
                        <div class="mtx-widget-banner course-banner">
                           <figure class="mtx-thumb">
                              <div class="mtx-thumb-image">
                                 <img class="b-lazy b-loaded" src="<?php echo ($title['image'] != '' && file_exists(DIR_FILES . '/job_titles/' . $title['image']) ? HTTP_FILES . '/job_titles/' . $title['image'] : HTTP_IMAGE . 'default.webp'); ?>" style="object-fit: cover;" alt="">
                              </div>
                           </figure>
                        </div>
                        <div class="mtx-widget-body enroll-info">
                           <div class="about-wrapper">
                              <h2 class="uk-h5">About the training</h2>
                              <ul class="additional-products uk-reset-list">
                                <li class="uk-margin-top">
                                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-card-list" viewBox="0 0 16 16">
                                    <path d="M14.5 3a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h13zm-13-1A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 14.5 2h-13z"/>
                                    <path d="M5 8a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7A.5.5 0 0 1 5 8zm0-2.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5zm0 5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5zm-1-5a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0zM4 8a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0zm0 2.5a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0z"/>
                                  </svg> <?php echo $title['title']; ?>  
                                </li>
                                <li class="uk-margin-top">
                                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-globe2" viewBox="0 0 16 16">
                                    <path d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8zm7.5-6.923c-.67.204-1.335.82-1.887 1.855-.143.268-.276.56-.395.872.705.157 1.472.257 2.282.287V1.077zM4.249 3.539c.142-.384.304-.744.481-1.078a6.7 6.7 0 0 1 .597-.933A7.01 7.01 0 0 0 3.051 3.05c.362.184.763.349 1.198.49zM3.509 7.5c.036-1.07.188-2.087.436-3.008a9.124 9.124 0 0 1-1.565-.667A6.964 6.964 0 0 0 1.018 7.5h2.49zm1.4-2.741a12.344 12.344 0 0 0-.4 2.741H7.5V5.091c-.91-.03-1.783-.145-2.591-.332zM8.5 5.09V7.5h2.99a12.342 12.342 0 0 0-.399-2.741c-.808.187-1.681.301-2.591.332zM4.51 8.5c.035.987.176 1.914.399 2.741A13.612 13.612 0 0 1 7.5 10.91V8.5H4.51zm3.99 0v2.409c.91.03 1.783.145 2.591.332.223-.827.364-1.754.4-2.741H8.5zm-3.282 3.696c.12.312.252.604.395.872.552 1.035 1.218 1.65 1.887 1.855V11.91c-.81.03-1.577.13-2.282.287zm.11 2.276a6.696 6.696 0 0 1-.598-.933 8.853 8.853 0 0 1-.481-1.079 8.38 8.38 0 0 0-1.198.49 7.01 7.01 0 0 0 2.276 1.522zm-1.383-2.964A13.36 13.36 0 0 1 3.508 8.5h-2.49a6.963 6.963 0 0 0 1.362 3.675c.47-.258.995-.482 1.565-.667zm6.728 2.964a7.009 7.009 0 0 0 2.275-1.521 8.376 8.376 0 0 0-1.197-.49 8.853 8.853 0 0 1-.481 1.078 6.688 6.688 0 0 1-.597.933zM8.5 11.909v3.014c.67-.204 1.335-.82 1.887-1.855.143-.268.276-.56.395-.872A12.63 12.63 0 0 0 8.5 11.91zm3.555-.401c.57.185 1.095.409 1.565.667A6.963 6.963 0 0 0 14.982 8.5h-2.49a13.36 13.36 0 0 1-.437 3.008zM14.982 7.5a6.963 6.963 0 0 0-1.362-3.675c-.47.258-.995.482-1.565.667.248.92.4 1.938.437 3.008h2.49zM11.27 2.461c.177.334.339.694.482 1.078a8.368 8.368 0 0 0 1.196-.49 7.01 7.01 0 0 0-2.275-1.52c.218.283.418.597.597.932zm-.488 1.343a7.765 7.765 0 0 0-.395-.872C9.835 1.897 9.17 1.282 8.5 1.077V4.09c.81-.03 1.577-.13 2.282-.287z"/>
                                  </svg>
                                  English
                                </li>
                              </ul>
                           </div>
                           <div class="includes-wrapper">
                              <h2 class="uk-h5">Includes</h2>
                              <ul class="includes uk-reset-list">
                                <li class="uk-margin-top">
                                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-grid-3x3-gap-fill" viewBox="0 0 16 16">
                                    <path d="M1 2a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V2zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2zM1 7a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V7zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V7zM1 12a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-2zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1v-2zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-2z"/>
                                  </svg>
                                  <?php echo $title['num_courses']; ?> courses
                                </li>
                                <li class="uk-margin-top">
                                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-play" viewBox="0 0 16 16">
                                    <path d="M6 6.883v4.234a.5.5 0 0 0 .757.429l3.528-2.117a.5.5 0 0 0 0-.858L6.757 6.454a.5.5 0 0 0-.757.43z"/>
                                    <path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/>
                                  </svg>
                                  <?php echo formatMinutes($title['duration'], '%02d hours %02d minutes'); ?>
                                </li>
                              </ul>
                           </div>
                           <div>
                              <h5 class="uk-display-inline-block uk-margin-right">Training type(s)</h5>
                              <li class="uk-margin-top">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-check" viewBox="0 0 16 16">
                                  <path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/>
                                </svg>
                                <?php echo $title['types']; ?>
                              </li>
                           </div>
                           <div>
                              <h5 class="uk-display-inline-block uk-margin-right">Schedule</h5>
                              <li class="uk-margin-top">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-check" viewBox="0 0 16 16">
                                  <path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/>
                                </svg>
                                Self-paced
                              </li>
                           </div>
                           <div class="mtx-widget-action">  
                              <div style="margin-bottom: 10px;">
                                <a href="#" class="uk-button uk-button-primary uk-display-block catalog-enroll-now" data-id="<?php echo $title['id']; ?>">Download or Customize Report</a>
                              </div>  
                              <div>
                                <a href="https://www.iti.com/learning-path-builder/setup-a-call" class="uk-button uk-button-primary uk-display-block external-link">Schedule 1-1 with Training Advisor</a>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </section>
      </div>
   </main>
</div>