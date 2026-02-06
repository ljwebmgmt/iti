<?php

$app->map('/client_users','ControllerHooks:users')->via('GET','POST');
$app->map('/hooks/content_actions','ControllerHooks:contentActions')->via('GET','POST');
$app->map('/certificate_log','ControllerHooks:certificateLog')->via('GET','POST');
$app->map('/assessment_result','ControllerHooks:assessmentResult')->via('GET','POST');
$app->map('/hooks/content_usage','ControllerHooks:contentUsage')->via('GET','POST');
$app->map('/hooks/learner_content','ControllerHooks:learnerContent')->via('GET','POST');
$app->map('/hooks/learner_log','ControllerHooks:learnerLog')->via('GET','POST');
$app->map('/hooks/learner_status_log','ControllerHooks:learnerStatusLog')->via('GET','POST');
$app->map('/hooks/learning_path_actions_log','ControllerHooks:learningPathActionsLog')->via('GET','POST');
$app->map('/hooks/testimonial_log','ControllerHooks:testimonialLog')->via('GET','POST');
$app->map('/hooks/certificates','ControllerHooks:certificates')->via('GET','POST');
$app->map('/hooks/meetings','ControllerHooks:meetings')->via('GET','POST');