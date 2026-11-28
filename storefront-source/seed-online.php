<?php
// Seed the browser-local NAM Studio WordPress Playground instance.
$wp_root = '/wordpress';
$catalog = __DIR__ . '/catalog';
require_once $wp_root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
if (!class_exists('WooCommerce')) { throw new Exception('WooCommerce must be active.'); }
update_option('blogname', 'NAM Studio');
update_option('blogdescription', 'Trang phục cơ bản. Lựa chọn có chủ đích.');
update_option('timezone_string', 'Asia/Ho_Chi_Minh');
update_option('WPLANG', 'vi');
update_option('woocommerce_currency', 'VND');
update_option('woocommerce_currency_pos', 'right_space');
update_option('woocommerce_price_num_decimals', 0);
update_option('woocommerce_price_thousand_sep', '.');
update_option('woocommerce_price_decimal_sep', ',');
update_option('woocommerce_default_country', 'VN');
update_option('woocommerce_calc_taxes', 'no');
update_option('woocommerce_store_address', 'Môi trường thử nghiệm học phần');
update_option('woocommerce_store_city', 'TP. Hồ Chí Minh');
update_option('woocommerce_enable_guest_checkout', 'yes');
update_option('woocommerce_enable_signup_and_login_from_checkout', 'no');
update_option('woocommerce_enable_myaccount_registration', 'yes');
update_option('woocommerce_registration_generate_username', 'yes');
update_option('woocommerce_registration_generate_password', 'no');
update_option('woocommerce_cod_settings', ['enabled'=>'yes','title'=>'Thanh toán khi nhận hàng (thử nghiệm)','description'=>'Đơn thử nghiệm học phần; không phát sinh giao dịch thực.','enable_for_methods'=>[], 'enable_for_virtual'=>'yes']);
update_option('woocommerce_onboarding_profile', ['completed'=>true,'skipped'=>true]);
update_option('woocommerce_coming_soon', 'no');
update_option('woocommerce_store_pages_only', 'no');
update_option('blog_public', 0);
WC_Install::create_pages();
$page_specs = [
 'home'=>['Trang chủ',''],
 'gioi-thieu'=>['Giới thiệu','<h2>NAM Studio</h2><p>Cửa hàng thử nghiệm phục vụ học phần. Danh mục, giá và tồn kho là dữ liệu mẫu để kiểm tra thao tác quản lý sản phẩm và mua sắm. Không tiếp nhận đơn hàng thật.</p><p>Hình sản phẩm sử dụng bộ dữ liệu mẫu chính thức của WooCommerce. Tên và giá được điều chỉnh cho bối cảnh thử nghiệm.</p>'],
];
foreach ($page_specs as $slug=>$spec) {
 $existing = get_page_by_path($slug);
 $id = wp_insert_post(['ID'=>$existing ? $existing->ID : 0,'post_type'=>'page','post_status'=>'publish','post_title'=>$spec[0],'post_name'=>$slug,'post_content'=>$spec[1]]);
 if ($slug === 'home') { update_option('page_on_front',$id); update_option('show_on_front','page'); }
}
foreach (['shop'=>'Cửa hàng','cart'=>'Giỏ hàng','checkout'=>'Thanh toán','myaccount'=>'Tài khoản'] as $key=>$title) {
 $id = wc_get_page_id($key);
 if ($id>0) {
  $content = ['cart'=>'[woocommerce_cart]','checkout'=>'[woocommerce_checkout]','myaccount'=>'[woocommerce_my_account]'][$key] ?? '';
  if ($key === 'myaccount') $content = '<p class="nam-demo-account-note">Tài khoản chỉ dùng trong phiên demo này; tải lại trang có thể khởi tạo lại dữ liệu.</p>' . $content;
  wp_update_post(['ID'=>$id,'post_title'=>$title,'post_content'=>$content]);
 }
}
$zone = new WC_Shipping_Zone(0);
$methods = $zone->get_shipping_methods();
if (!$methods) { $instance = $zone->add_shipping_method('flat_rate'); update_option('woocommerce_flat_rate_'.$instance.'_settings',['title'=>'Giao hàng thử nghiệm','tax_status'=>'none','cost'=>'0']); }
$items = json_decode(file_get_contents($catalog . '/products.json'),true);
$record=[];
foreach ($items as $i=>$row) {
 $term = term_exists($row['category_slug'],'product_cat');
 if (!$term) $term=wp_insert_term($row['category'],'product_cat',['slug'=>$row['category_slug']]);
 if (is_wp_error($term)) throw new Exception($term->get_error_message());
 $tid=(int)$term['term_id'];
 $existing_id=wc_get_product_id_by_sku($row['sku']);
 $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Simple();
 $product->set_name($row['name']); $product->set_slug($row['slug']);
 $product->set_status('publish'); $product->set_catalog_visibility('visible');
 $product->set_description($row['description']); $product->set_short_description($row['short_description']);
 $product->set_sku($row['sku']); $product->set_regular_price((string)$row['price']);
 $product->set_manage_stock(true); $product->set_stock_quantity((int)$row['stock']);
 $product->set_stock_status('instock'); $product->set_backorders('no');
 $product->set_category_ids([$tid]); $product->set_featured($i<8);
 $product->set_reviews_allowed(false);
 $pid=$product->save();
 wp_set_object_terms($pid,$row['tags'],'product_tag');
 if (!$product->get_image_id()) {
  $image_path = $catalog . '/' . $row['image_local'];
  if (!is_file($image_path)) throw new Exception('Missing image '.$row['sku']);
  $upload=wp_upload_bits(basename($image_path),null,file_get_contents($image_path));
  if (!empty($upload['error'])) throw new Exception($upload['error']);
  $mime=wp_check_filetype($upload['file']);
  $aid=wp_insert_attachment(['post_mime_type'=>$mime['type'],'post_title'=>$row['name'],'post_status'=>'inherit'],$upload['file'],$pid);
  wp_update_attachment_metadata($aid,wp_generate_attachment_metadata($aid,$upload['file']));
  update_post_meta($aid,'_wp_attachment_image_alt',$row['name']);
  update_post_meta($aid,'_nam_source_url',$row['image_source']);
  $product->set_image_id($aid); $product->save();
 }
 update_term_meta($tid,'thumbnail_id',$product->get_image_id());
 $record[]=['id'=>$pid,'sku'=>$row['sku'],'name'=>$row['name'],'price'=>$product->get_price(),'stock'=>$product->get_stock_quantity(),'category'=>$row['category'],'url'=>get_permalink($pid),'image'=>wp_get_attachment_url($product->get_image_id())];
}
// Remove only WordPress's default Uncategorized PRODUCT category when empty.
$uncategorized=get_term_by('slug','uncategorized','product_cat');
if($uncategorized && !$uncategorized->count) { update_option('default_product_cat', $tid); wp_delete_term($uncategorized->term_id,'product_cat'); }
switch_theme('nam-studio');
update_option('permalink_structure','/%postname%/');
flush_rewrite_rules();
wc_delete_product_transients();
echo json_encode(['site'=>home_url('/'),'wordpress'=>get_bloginfo('version'),'woocommerce'=>WC()->version,'php'=>PHP_VERSION,'database'=>'SQLite','theme'=>wp_get_theme()->get('Name'),'products'=>$record,'pages'=>['shop'=>wc_get_page_permalink('shop'),'cart'=>wc_get_cart_url(),'checkout'=>wc_get_checkout_url(),'account'=>wc_get_page_permalink('myaccount')]], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
