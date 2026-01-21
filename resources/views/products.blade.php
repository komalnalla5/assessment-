<!DOCTYPE html>

<html>

<head>

    <title>CartGeek</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.1.3/css/bootstrap.min.css" />

    <link href="https://cdn.datatables.net/1.10.16/css/jquery.dataTables.min.css" rel="stylesheet">

    <link href="https://cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css" rel="stylesheet">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.js"></script>  

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.0/jquery.validate.js"></script>

    <script src="https://cdn.datatables.net/1.10.16/js/jquery.dataTables.min.js"></script>

    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"></script>

    <script src="https://cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js"></script>

</head>

<body>

      
<div class="container">
    <h1>Products</h1>
    <a class="btn btn-success" href="javascript:void(0)" id="createNewProduct"> Create New Product</a>
    <table class="table table-bordered data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Product Name</th>
                <th>Product Price</th>
                <th>Product Desccription</th>
                <th>Product Image</th>
                <th>Created At</th>
                <th width="280px">Action</th>
            </tr>
        </thead>
        <tbody>
        </tbody>
    </table>
</div>

<div class="modal fade" id="productModel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="modelHeading"></h4>
            </div>
            <div class="modal-body">
                <form id="productForm" name="productForm" class="form-horizontal">
                   <input type="hidden" name="product_id" id="product_id">
                    <div class="form-group ">
                        <label for="name" class="col-sm-4 control-label">Product Name</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="product_name" name="product_name" placeholder="Enter Product Name" value="">
                            <span class="text-danger error-text product_name_error"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-4 control-label">Product Price</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="product_price" name="product_price" placeholder="Enter Product Price" value="">
                            <span class="text-danger error-text product_price_error"></span>
                        </div>
                    </div>

                     <div class="form-group">
                        <label class="col-sm-3 control-label">Description</label>
                        <div class="col-sm-9">
                            <textarea id="product_description" name="product_description" placeholder="Enter Product Description" class="form-control"></textarea>
                            <span class="text-danger error-text product_description_error"></span>
                        </div>
                    </div>

                    <div class="form-group">
                    <label for="images">Upload Images</label>
                    
                    <input type="file" 
                            class="form-control" 
                            id="images" 
                            name="images[]" 
                            multiple>
                    <input type="hidden" name="remove_images" id="remove_images">
                    <span class="text-danger error-text images_error"></span>
                    <div id="oldImagesPreview" class="mt-2"></div>
                    </div>
                    
                    <div class="col-sm-offset-2 col-sm-10">
                     <button type="submit" class="btn btn-primary" id="saveBtn" value="create">Save
                     </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>

  
<script type="text/javascript">

  $(function () {
    $.ajaxSetup({
          headers: {
              'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
    });

    // Listing by yajra
    var table = $('.data-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('products.index') }}",
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex'},
            {data: 'product_name', name: 'product_name'},
            {data: 'product_price', name: 'product_price'},
            {data: 'product_description', name: 'product_description'},
            {data: 'product_image', name: 'product_image'},
            {data: 'created_at', name: 'created_at'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ]
    });
     
    // create product section
    $('#createNewProduct').click(function () {
        $('#saveBtn').val("create-product");
        $('#product_id').val('');
        $('.error-text').text('');
        $('#productForm').trigger("reset");
        $('#modelHeading').html("Create New Product");
           $('#oldImagesPreview').html(''); 
        $('#productModel').modal('show');
    });

    // Edit product form section
    $('body').on('click', '.editProduct', function () {
        var product_id = $(this).data('id');

        $.get("{{ route('products.index') }}" + '/' + product_id + '/edit', function (data) {
            $('#product_id').val(data.id);
              removedImages = [];
            $('#remove_images').val('');
            $('#product_name').val(data.product_name);
            $('#product_price').val(data.product_price);
            $('#product_description').val(data.product_description);
            // image delete manage
                  let imagesHtml = '';
                if (data.product_image) {
                    let images = JSON.parse(data.product_image);
                    images.forEach(function (img) {
                        imagesHtml += `
                            <div class="image-box d-inline-block position-relative me-2 mb-2">
                                <img src="/images/${img}" width="70">
                                <span class="remove-image"
                                    data-image="${img}"
                                    style="
                                        position:absolute;
                                        top:-5px;
                                        right:-5px;
                                        background:red;
                                        color:white;
                                        border-radius:50%;
                                        cursor:pointer;
                                        padding:2px 6px;
                                    ">×</span>
                            </div>`;
                    });
                }
                $('#oldImagesPreview').html(imagesHtml);
                $('#productModel').modal('show');
        });
    });

    // remove image
    let removedImages = [];
    $('body').on('click', '.remove-image', function () {
        // console.log('remove image calling');
        let image = $(this).data('image');
        removedImages.push(image);
        $('#remove_images').val(JSON.stringify(removedImages));
        $(this).closest('.image-box').remove();
    });
    // end

    $('#saveBtn').click(function (e) {
        e.preventDefault();
        $(this).html('Sending..');
       let formData = new FormData($('#productForm')[0]); 
        $.ajax({
        data: formData,
        url: "{{ route('products.store') }}",
        type: "POST",
        dataType: 'json',
        contentType: false,
        processData: false,
        success: function (data) {
             $('.error-text').text('');
            $('#productForm').trigger("reset");
            $('#productModel').modal('hide');
            table.draw();
        },
        error: function(response){
             let res = JSON.parse(response.responseText);
             console.log('res data', res);
             console.log('check IMG', res.images);
            $('.error-text').text('');
            if(res.status == 'error'){
                if(res.product_name){
                    $('.product_name_error').text(res.product_name);
                }
                if(res.product_price){
                    $('.product_price_error').text(res.product_price);
                }
                if(res.product_description){
                    $('.product_description_error').text(res.product_description);
                }
                 if(res.images){
                    $('.images_error').text(res.images);
                }
            }
        }
      });
    });

//delete product section
    $('body').on('click', '.deleteProduct', function () {
        var product_id = $(this).data("id");
        confirm("Are You sure want to delete !");
        $.ajax({
            type: "DELETE",
            url: "{{ route('products.store') }}"+'/'+product_id,
            success: function (data) {
                table.draw();
            },
            error: function (data) {
                console.log('Error:', data);
            }
        });
    });
  });

</script>

</html>

