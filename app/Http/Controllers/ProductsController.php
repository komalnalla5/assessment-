<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Product; 
use Illuminate\Support\Facades\Validator;

use Carbon\Carbon;

class ProductsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Product::latest()->get();
            return Datatables::of($data)
                ->addIndexColumn()
                ->editColumn('created_at', function ($row) {
                    return \Carbon\Carbon::parse($row->created_at)->format('d-n-Y');
                })
                ->addColumn('product_image', function ($row) {
                $imgs = '';
                if(!empty($row->product_image)){
                    foreach (json_decode($row->product_image) ?? [] as $img) {
                        $imgs .= '<img src="'.url('images/'.$img).'" width="100%" width="100%" style="margin-right:5px;margin-top: 5px">';
                    }
                }
                return $imgs;
            })
            ->addColumn('action', function ($row) {
                return '
                <a href="javascript:void(0)" data-id="'.$row->id.'" class="edit btn btn-primary btn-sm editProduct" style="margin-left: 60px; margin-bottom: -10px">Edit</a>
                <a href="javascript:void(0)" data-id="'.$row->id.'" class="btn btn-danger btn-sm deleteProduct" style=" margin-top: 10px">Delete</a>
                ';
            })
            ->rawColumns(['product_image', 'action'])
            ->make(true);
        }
        return view('products');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

public function store(Request $request)
{
    $rules = [
        'product_name' => 'required|string',
        'product_price' => 'required|numeric',
        'product_description' => 'required|string|max:200',
        'images.*' => 'image|mimes:jpg,jpeg,png|max:2048',
    ];

    if (!$request->product_id) {
        $rules['images'] = 'required';
    }

    $messages = [
        'product_name.required' => 'Product name is required',
        'product_price.required' => 'Product price is required',
        'product_price.numeric' => 'Product price must be a number',
        'product_description.required' => 'Product description is required',
        'product_description.max' => 'Maximum 200 characters allowed',
         'images.required' => 'At least one image is required',
        'images.*.image' => 'File must be an image',
        'images.*.mimes' => 'Only JPG and PNG images are allowed',
        'images.*.max' => 'Image size must be less than 2MB',
       
    ];

    $validator = Validator::make($request->all(), $rules, $messages);
    if ($validator->fails()) {
        
    $requiredError = $validator->errors()->get('images');
    $fileErrors = $validator->errors()->get('images.*'); 
    $fileErrorsFlat = [];
    if($fileErrors){
        foreach($fileErrors as $fe){
            $fileErrorsFlat = array_merge($fileErrorsFlat, $fe);
        }
    }

    // Merge file errors
    $allImageErrors = array_merge($requiredError ?? [], $fileErrorsFlat);
        return response()->json([
            'status' => 'error',
            'product_name' => $validator->errors()->first('product_name'),
            'product_price' => $validator->errors()->first('product_price'),
            'product_description' => $validator->errors()->first('product_description'),
            'images' => implode(', ', $allImageErrors),
        ], 422);
    }

    $images = [];
    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $name = time().'_'.uniqid().'.'.$image->extension();
            $image->move(public_path('images'), $name);
            $images[] = $name;
        }
    }

    if ($request->remove_images && $request->product_id) {
    $removeImages = json_decode($request->remove_images, true);
    $product = Product::find($request->product_id);
    $oldImages = json_decode($product->product_image, true) ?? [];

    foreach ($removeImages as $img) {
        if (file_exists(public_path('images/'.$img))) {
            unlink(public_path('images/'.$img));
        }
        $oldImages = array_diff($oldImages, [$img]);
    }

    // remaining old images and new uploads
    $images = array_merge($oldImages, $images);
}

    $data = [
        'product_name' => $request->product_name,
        'product_price' => $request->product_price,
        'product_description' => $request->product_description,
        'product_image' => json_encode($images),
    ];

    Product::updateOrCreate(
        ['id' => $request->product_id],
        $data
    );

    return response()->json([
        'status' => 'success',
        'message' => 'Product saved successfully'
    ]);
}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::find($id);
        return response()->json($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Product::find($id)->delete();
        return response()->json(['success'=>'Product deleted successfully.']);
    }
}
