<!DOCTYPE html>
<html class="no-js">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <title><?php echo isset($header_title) && $header_title != '' ? $header_title . ' - ' : '' ?> <?php echo 'Industrial Training International'; ?></title>
        <meta http-equiv="cache-control" content="max-age=0" />
        <meta http-equiv="cache-control" content="no-cache" />
        <meta http-equiv="expires" content="0" />
        <meta http-equiv="expires" content="Tue, 01 Jan 1980 1:00:00 GMT" />
        <meta http-equiv="pragma" content="no-cache" />
        <base href="<?php echo HTTP_MAIN_SERVER ?>">
        <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
        <link href="assets/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
        <link rel="preconnect" href="https://fonts.gstatic.com">
        <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
        <!-- <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet"> -->
        <link href="assets/css/sb-admin.min.css?ver=1" rel="stylesheet">
        <link href="assets/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
        <link href="assets/vendor/chosen/component-chosen.min.css" rel="stylesheet">
        <link href="assets/vendor/summernote/summernote-bs4.min.css" rel="stylesheet">
        <link href="assets/vendor/datepicker/datepicker.css" rel="stylesheet">
        <link href="assets/vendor/timepicker/timepicker.min.css" rel="stylesheet">
        <?php
            if (!empty($aCSS)) {
                foreach ($aCSS as $sCss) {
                    echo '<link rel="stylesheet" href="' . $sCss . '?' . time() . '">' . "\n";
                }
            }
            ?>
        <link href="assets/css/styles.css?<?php echo time(); ?>" rel="stylesheet" />
        <link rel="shortcut icon" href="assets/img/favicon.ico" type="image/x-icon">
        <link rel="icon" href="assets/img/favicon.ico" type="image/x-icon">
    </head>

    <body id="page-top" class="<?php echo (isset($iframe) ? 'iframe' : ''); ?>">
    <div id="wrapper">
      <?php if(isset($_SESSION['user_id']) && !isset($iframe)): ?>
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
      <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?php echo HTTP_MAIN_SERVER; ?>dashboard">
        <div class="sidebar-brand-icon">
          <img src="<?php echo HTTP_IMAGE; ?>short_logo.png" class="img-fluid w-50" />
        </div>
      </a>

      <!-- Divider -->
      <hr class="sidebar-divider my-0">

      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>dashboard">
          <i class="fas fa-fw fa-tachometer-alt"></i>
          <span>Dashboard</span></a>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <?php if(!$_SESSION['is_customer']): ?>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/list">
          <i class="fas fa-fw fa-users"></i>
          <span>Customers</span>
        </a>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>user/list">
          <i class="fas fa-fw fa-users"></i>
          <span>Users</span>
        </a>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="#" data-toggle="collapse" data-target="#collapseCourses" aria-expanded="true" aria-controls="collapseSettings">
          <i class="fas fa-fw fa-certificate"></i>
          <span>Courses</span>
        </a>
        <div id="collapseCourses" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar" style="">
          <div class="py-2 collapse-inner">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>course/list">All Courses</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>course/config">Meta Fields Configuration</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>course/import">Import Courses</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>course/mapping">Courses Mapping</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>course/files">Imported Files Summary</a>
          </div>
        </div>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="#" data-toggle="collapse" data-target="#collapseLPB" aria-expanded="true" aria-controls="collapseLPB">
          <i class="fas fa-fw fa-certificate"></i>
          <span>Learning Path Builder</span>
        </a>
        <div id="collapseLPB" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar" style="">
          <div class="py-2 collapse-inner">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>lpb/dashboard">Dashboard</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>lpb/categories">Categories/Types</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>lpb/job_titles">Job Titles</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>lpb/submission/all">Submissions List</a>
          </div>
        </div>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="#" data-toggle="collapse" data-target="#collapseEvents" aria-expanded="true" aria-controls="collapseEvents">
          <i class="fas fa-fw fa-calendar"></i>
          <span>Events</span>
        </a>
        <div id="collapseEvents" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar" style="">
          <div class="py-2 collapse-inner">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>event/list">All Events</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>event/issue_certificates">Certificate Assignment</a>
          </div>
        </div>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>coupon/list">
          <i class="fas fa-fw fa-ticket-alt"></i>
          <span>Coupons</span>
        </a>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="#" data-toggle="collapse" data-target="#collapseSettings" aria-expanded="true" aria-controls="collapseSettings">
          <i class="fas fa-fw fa-cog"></i>
          <span>Settings</span>
        </a>
        <div id="collapseSettings" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar" style="">
          <div class="py-2 collapse-inner">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>user/permissions">User Type Permissions</a>
            <hr class="sidebar-divider d-none d-md-block">
            <a class="collapse-item" href="<?php echo HTTP_MAIN_SERVER; ?>configuration">Configuration</a>
          </div>
        </div>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>simulator/xml_generator">
          <i class="fas fa-fw fa-code"></i>
          <span>XML Generator</span>
        </a>
      </li>
      <?php else: ?>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/config/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fas fa-fw fa-users"></i>
            <span>Report Configs</span>
          </a>
        </li>
        <hr class="sidebar-divider d-none d-md-block">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/learners/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fa fa-users"></i>
            <span>Bulk Import Learners</span>
          </a>
        </li>
        <hr class="sidebar-divider d-none d-md-block">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/assignment/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fa fa-certificate"></i>
            <span>Bulk Course Assignment</span>
          </a>
        </li>
        <hr class="sidebar-divider d-none d-md-block">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/learners/dual_role/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fa fa-users"></i>
            <span>Assign Dual Roles</span>
          </a>
        </li>
        <hr class="sidebar-divider d-none d-md-block">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/issue_certificates/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fa fa-certificate"></i>
            <span>Issue certificates</span>
          </a>
        </li>
        <hr class="sidebar-divider d-none d-md-block">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>customer/reset_progress/<?php echo $_SESSION['panorama_id']; ?>">
            <i class="fa fa-sync"></i>
            <span>Reset Course Progress</span>
          </a>
        </li>
      <?php endif; ?>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link" href="<?php echo HTTP_MAIN_SERVER; ?>participant/orders">
          <i class="fas fa-fw fa-list-alt"></i>
          <span>Shopify Orders</span>
        </a>
      </li>
      <hr class="sidebar-divider d-none d-md-block">
      <li class="nav-item">
        <a class="nav-link dont-hide" href="<?php echo ($_SESSION['panorama_id'] == 1 ? 'https://documenter.getpostman.com/view/7332963/UVC8CRQS' : 'https://documenter.getpostman.com/view/7332963/UVyoXJk7'); ?>" target="_blank">
          <i class="fas fa-fw fa-book"></i>
          <span>Documentation</span>
        </a>
      </li>

      <!-- Sidebar Toggler (Sidebar) -->
      <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
      </div>
    </ul>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
              <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                <i class="fa fa-bars"></i>
              </button>

              <?php if(isset($_SESSION['panoramas']) && !empty($_SESSION['panoramas']) && !empty($aUserPanoramas)): ?>
                <form class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100 navbar-search">
                    <?php echo CHtml::dropDownList('panorama_id',(isset($_SESSION['panorama_id']) ? $_SESSION['panorama_id'] : ''),$aUserPanoramas,array('class' => 'form-control w-100 change-panorama')); ?>
                </form>
              <?php endif; ?>
              <!-- Topbar Navbar -->
              <ul class="navbar-nav ml-auto">
                <!-- Nav Item - User Information -->
                <li class="nav-item dropdown no-arrow">
                  <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo $_SESSION['name']; ?></span>
                    <?php if(isset($_SESSION['avatar']) && $_SESSION['avatar'] != '' && file_exists(DIR_FILES . '/avatars/' . $_SESSION['avatar'])): ?>
                      <img class="img-profile rounded-circle" src="<?php echo HTTP_FILES . '/avatars/' . $_SESSION['avatar']; ?>">
                    <?php else: ?>
                      <span class="user-initials"><?php echo substr($_SESSION['name'], 0,1); ?></span>
                    <?php endif; ?>
                  </a>
                  <!-- Dropdown - User Information -->
                  <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                    <?php if(isset($_SESSION['permissions']['/user/profile']) && $_SESSION['permissions']['/user/profile'] == 2): ?>
                      <a class="dropdown-item" href="<?php echo HTTP_MAIN_SERVER; ?>user/profile/<?php echo $_SESSION['user_id']; ?>">
                        <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                        Edit Profile
                      </a>
                      <div class="dropdown-divider"></div>
                    <?php endif; ?>
                    <a class="dropdown-item" href="<?php echo HTTP_MAIN_SERVER; ?>user/password">
                      <i class="fas fa-lock fa-sm fa-fw mr-2 text-gray-400"></i>
                      Change Password
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?php echo HTTP_MAIN_SERVER; ?>logout">
                      <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                      Logout
                    </a>
                  </div>
                </li>

              </ul>

            </nav>
            <?php else: ?>
              <div id="content-wrapper" class="d-flex flex-column">
                <div id="content">
            <?php endif; ?>
            <div id="page-wrapper">
              <div class="container-fluid">
                <?php if (isset($flash['success'])) : ?>
                    <div class="alert alert-success flash"><?php echo $flash['success']; ?></div>
                <?php endif; ?>
                <?php if(isset($flash['dismissible-success'])): ?>
                  <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $flash['dismissible-success']; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                <?php endif; ?>
                <?php if (isset($flash['error'])) : ?>
                    <div class="alert alert-danger flash"><?php echo $flash['error']; ?></div>
                <?php endif; ?>
              </div>
              <?php echo $yield ?>
            </div>
        </div>
        <?php if(!isset($iframe)): ?>
          <footer class="sticky-footer bg-white">
            <div class="container my-auto">
              <div class="copyright text-center my-auto">
                <span>© <?php echo date('Y'); ?> Industrial Training International. All Rights Reserved.</span>
              </div>
            </div>
          </footer>
        <?php endif; ?>
    </div>
    <!-- End of Content Wrapper -->
</div>
<!-- End of Page Wrapper -->

  <a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>
            <script type="text/javascript">
                var baseUrl = '<?php echo HTTP_MAIN_SERVER ?>';
                var permissions = JSON.parse('<?php echo json_encode((isset($_SESSION['permissions']) ? $_SESSION['permissions'] : array())); ?>');
                var isClient = '<?php echo (isset($_SESSION['is_customer']) && $_SESSION['is_customer'] ? "1" : "0"); ?>';
                var globalParams = { '<?php echo $csrf_key ?>' : '<?php echo $csrf_token; ?>'};
                var userId = '<?php echo $_SESSION['user_id']; ?>';
<?php
if (!empty($aVarScript)) {
    foreach ($aVarScript as $sScript) {
        echo $sScript . "\n";
    }
}
?>
            </script>
            <!-- Bootstrap core JavaScript-->
            <script src="assets/vendor/jquery/jquery.min.js"></script>
            <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
            <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
            <!-- <script src="assets/vendor/jquery-easing/jquery.easing.min.js"></script> -->
            <script src="assets/js/sb-admin.min.js"></script>
            <script src="assets/vendor/datatables/jquery.dataTables.min.js"></script>
            <script src="assets/vendor/datatables/dataTables.bootstrap4.min.js"></script>
            <script src="assets/vendor/chosen/chosen.jquery.min.js"></script>
            <script src="assets/vendor/input-masking/jquery.mask.min.js"></script>
            <script src="assets/vendor/summernote/summernote-bs4.min.js"></script>
            <script src="assets/vendor/moment/moment.min.js"></script>
            <script src="assets/vendor/datepicker/datepicker.min.js"></script>
            <script src="assets/vendor/timepicker/timepicker.min.js"></script>
            <?php
            if (!empty($aScript)) {
                foreach ($aScript as $sScript) {
                    echo '<script type="text/javascript" src="' . $sScript . '?' . time() . '"></script>' . "\n";
                }
            }
            ?>
            <script src="assets/js/script.js?<?php echo time(); ?>"></script>
            <script type="text/javascript">
                $(document).ready(function(e) {

                    var forms = $('form');
                    $.each(forms,function(i,val) {
                        $(this).last().append('<input type="hidden" name="<?php echo $csrf_key; ?>" value="<?php echo $csrf_token; ?>">');
                    });

                    $.ajaxSetup({
                       data: globalParams,
                       global: true
                    });

                    base = baseUrl.substring(0, baseUrl.length-1);

                    $('ul.navbar-nav.sidebar .nav-item a[href]').each(function() {
                        if($(this).attr('href') == '#' || $(this).hasClass('dont-hide'))
                          return;
                        var href = $(this).attr('href').replace(base,'');
                        var parts = href.split('/');
                        if(!isNaN(parts[parts.length - 1]))
                          parts.pop();
                        href = parts.join('/');
                        if(!permissions.hasOwnProperty(href) || permissions[href] == 0) {
                          $(this).addClass('hide');
                          if($(this).hasClass('collapse-item'))
                            $(this).next('.sidebar-divider').remove();
                        }
                    });

                    $('ul.navbar-nav.sidebar li.nav-item:not(.hide').each(function() {
                        var length = $('a[href!="#"]',this).length;
                        if(length > 0 && $('a[href!="#"].hide',this).length == length) {
                            $(this).prev('.sidebar-divider').remove();
                            $(this).remove();
                        }
                    });

<?php
if (!empty($aInlineScript)) {
    foreach ($aInlineScript as $sScript) {
        echo $sScript . "\n";
    }
}
?>
                });
                </script>
                
        </body>
</html>
