<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
        </div>
        <div class="card-body">
            <form class="filter-form mb-2">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="publisher">Publisher: </label>
                        <select name="publisher" id="publisher" class="form-control chosen-select" data-placeholder="Select Option">
                            <option></option>
                            <?php foreach($aPublisher as $publisher): ?>
                                <option value="<?php echo $publisher; ?>"><?php echo $publisher; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="publishers" value="<?php echo implode(',', $aPublisher); ?>" />
                    </div>
                    <div class="form-group col-md-6">
                        <label for="selected">Status: </label>
                        <div class="form-control">
                            <div class="form-check form-check-inline">
                              <input class="form-check-input" type="radio" name="selected" id="selected_yes" value="1">
                              <label class="form-check-label" for="selected_yes">Published</label>
                            </div>
                            <div class="form-check form-check-inline">
                              <input class="form-check-input" type="radio" name="selected" id="selected_no" value="0">
                              <label class="form-check-label" for="selected_no">Un-Published</label>
                            </div>
                            <div class="form-check form-check-inline">
                              <input class="form-check-input" type="radio" name="selected" id="selected_both" value="-1" checked="true">
                              <label class="form-check-label" for="selected_both">N/A</label>
                            </div>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit"><i class="fa fa-filter"></i> Filter</button>
            </form>
            <hr/>
            <input type="hidden" class="customer_id" value="<?php echo $id; ?>">
            <div class="mb-2">
                <button class="btn btn-primary btn-sm btn-action-all" data-action="publish">Publish All</button>
                <button class="btn btn-danger btn-sm btn-action-all" data-action="unpublish">Un-Publish All</button>
            </div>
            
            <table class="table table-bordered nowrap table-sm ajax-grid client-courses" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th class="text-center">Publish</th>
                        <th>Publisher</th>
                        <th>Title</th>
                        <th>Price</th>
                        <th>Topic</th>
                        <th>Language</th>
                        <th>Resource Type</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table> 
        </div>
    </div>
</div>