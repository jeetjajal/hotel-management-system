<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$act = $_POST['act'] ?? $_GET['act'] ?? '';
$id  = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($act==='add_cat') {
        $name = sanitize($_POST['category_name']);
        $icon = sanitize($_POST['icon']);
        $ord  = (int)$_POST['display_order'];
        mysqli_query($conn,"INSERT INTO food_categories (category_name,icon,display_order) VALUES ('$name','$icon',$ord)");
        $_SESSION['alert']=['msg'=>'Category added!','type'=>'success'];
    } elseif ($act==='edit_cat') {
        $name = sanitize($_POST['category_name']);
        $icon = sanitize($_POST['icon']);
        $ord  = (int)$_POST['display_order'];
        mysqli_query($conn,"UPDATE food_categories SET category_name='$name',icon='$icon',display_order=$ord WHERE category_id=$id");
        $_SESSION['alert']=['msg'=>'Category updated!','type'=>'success'];
    } elseif ($act==='add_item') {
        $cat   = (int)$_POST['category_id'];
        $name  = sanitize($_POST['item_name']);
        $desc  = sanitize($_POST['description']);
        $price = (float)$_POST['price'];
        $veg   = isset($_POST['is_vegetarian']) ? 1 : 0;
        $best  = isset($_POST['is_bestseller']) ? 1 : 0;
        $avail = isset($_POST['is_available']) ? 1 : 0;
        $img   = sanitize($_POST['image_url'] ?? '');
        mysqli_query($conn,"INSERT INTO restaurant_menu
            (category_id,item_name,description,price,is_vegetarian,is_bestseller,is_available,image_url)
            VALUES ($cat,'$name','$desc',$price,$veg,$best,$avail,'$img')");
        $_SESSION['alert']=['msg'=>'Menu item added!','type'=>'success'];
    } elseif ($act==='edit_item') {
        $cat   = (int)$_POST['category_id'];
        $name  = sanitize($_POST['item_name']);
        $desc  = sanitize($_POST['description']);
        $price = (float)$_POST['price'];
        $veg   = isset($_POST['is_vegetarian']) ? 1 : 0;
        $best  = isset($_POST['is_bestseller']) ? 1 : 0;
        $avail = isset($_POST['is_available']) ? 1 : 0;
        $img   = sanitize($_POST['image_url'] ?? '');
        mysqli_query($conn,"UPDATE restaurant_menu SET
            category_id=$cat, item_name='$name', description='$desc', price=$price,
            is_vegetarian=$veg, is_bestseller=$best, is_available=$avail, image_url='$img'
            WHERE menu_id=$id");
        $_SESSION['alert']=['msg'=>'Menu item updated!','type'=>'success'];
    }
    header('Location: menu.php'); exit();
}

if ($act==='del_cat' && $id) {
    mysqli_query($conn,"DELETE FROM food_categories WHERE category_id=$id");
    $_SESSION['alert']=['msg'=>'Category deleted.','type'=>'warning'];
    header('Location: menu.php'); exit();
}
if ($act==='del_item' && $id) {
    mysqli_query($conn,"DELETE FROM restaurant_menu WHERE menu_id=$id");
    $_SESSION['alert']=['msg'=>'Menu item deleted.','type'=>'warning'];
    header('Location: menu.php'); exit();
}
if ($act==='toggle' && $id) {
    mysqli_query($conn,"UPDATE restaurant_menu SET is_available = NOT is_available WHERE menu_id=$id");
    header('Location: menu.php'); exit();
}

$editCat  = ($act==='edit_cat'  && $id) ? mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM food_categories WHERE category_id=$id")) : null;
$editItem = ($act==='edit_item' && $id) ? mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM restaurant_menu WHERE menu_id=$id")) : null;

$cats  = mysqli_query($conn,"SELECT * FROM food_categories ORDER BY display_order");
$items = mysqli_query($conn,
    "SELECT rm.*, fc.category_name FROM restaurant_menu rm
     LEFT JOIN food_categories fc ON rm.category_id=fc.category_id
     ORDER BY fc.display_order, rm.item_name");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='Food Menu';
include 'layout_head.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <!-- Category Form -->
    <div class="form-card">
      <h5><i class="fas fa-tags me-2" style="color:#C9A84C;"></i><?= $editCat ? 'Edit Category' : 'Add Category' ?></h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editCat ? 'edit_cat' : 'add_cat' ?>">
        <?php if ($editCat): ?><input type="hidden" name="id" value="<?= $editCat['category_id'] ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Category Name *</label>
          <input type="text" class="form-control" name="category_name" required value="<?= htmlspecialchars($editCat['category_name'] ?? '') ?>">
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label">Icon (emoji)</label>
            <input type="text" class="form-control" name="icon" value="<?= htmlspecialchars($editCat['icon'] ?? '🍽️') ?>" style="font-size:1.4rem;text-align:center;">
          </div>
          <div class="col">
            <label class="form-label">Sort Order</label>
            <input type="number" class="form-control" name="display_order" value="<?= $editCat['display_order'] ?? 0 ?>">
          </div>
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editCat ? 'Update Category' : 'Add Category' ?></button>
        <?php if ($editCat): ?><a href="menu.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel</a><?php endif; ?>
      </form>
    </div>

    <!-- Menu Item Form -->
    <div class="form-card">
      <h5><i class="fas fa-hamburger me-2" style="color:#C9A84C;"></i><?= $editItem ? 'Edit Item' : 'Add Menu Item' ?></h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editItem ? 'edit_item' : 'add_item' ?>">
        <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['menu_id'] ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Category *</label>
          <select class="form-select" name="category_id" required>
            <?php $c2=mysqli_query($conn,"SELECT * FROM food_categories ORDER BY display_order"); while($c=mysqli_fetch_assoc($c2)): ?>
            <option value="<?=$c['category_id']?>" <?=($editItem['category_id']??0)==$c['category_id']?'selected':''?>><?= $c['icon'] ?> <?= htmlspecialchars($c['category_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Item Name *</label>
          <input type="text" class="form-control" name="item_name" required value="<?= htmlspecialchars($editItem['item_name'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-2">
          <label class="form-label">Price (₹) *</label>
          <input type="number" class="form-control" name="price" step="0.01" required value="<?= $editItem['price'] ?? '' ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Image URL</label>
          <input type="text" class="form-control" name="image_url" placeholder="https://… or images/filename.jpg" value="<?= htmlspecialchars($editItem['image_url'] ?? '') ?>">
        </div>
        <div class="mb-3 d-flex gap-3 flex-wrap">
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_vegetarian" id="veg" <?= !empty($editItem) && $editItem['is_vegetarian'] ? 'checked' : (!$editItem ? 'checked' : '') ?>><label class="form-check-label" for="veg">🌿 Vegetarian</label></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_bestseller" id="best" <?= !empty($editItem['is_bestseller']) ? 'checked' : '' ?>><label class="form-check-label" for="best">⭐ Bestseller</label></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_available" id="avail" <?= !empty($editItem) && $editItem['is_available'] ? 'checked' : (!$editItem ? 'checked' : '') ?>><label class="form-check-label" for="avail">✅ Available</label></div>
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editItem ? 'Update Item' : 'Add Item' ?></button>
        <?php if ($editItem): ?><a href="menu.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <!-- Categories -->
    <div class="tcard mb-3">
      <div class="tc-head">
        <h4><i class="fas fa-tags me-2" style="color:#C9A84C;"></i>Food Categories</h4>
        <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($cats) ?> categories</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Icon</th><th>Category</th><th>Order</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($c = mysqli_fetch_assoc($cats)): ?>
          <tr>
            <td style="font-size:1.5rem;"><?= $c['icon'] ?></td>
            <td><?= htmlspecialchars($c['category_name']) ?></td>
            <td style="text-align:center;"><?= $c['display_order'] ?></td>
            <td>
              <a href="?act=edit_cat&id=<?=$c['category_id']?>" class="act-btn act-edit">Edit</a>
              <a href="?act=del_cat&id=<?=$c['category_id']?>" class="act-btn act-del ms-1" onclick="return confirm('Delete this category?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Menu Items -->
    <div class="tcard">
      <div class="tc-head">
        <h4><i class="fas fa-hamburger me-2" style="color:#C9A84C;"></i>Menu Items</h4>
        <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($items) ?> items</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Flags</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($m = mysqli_fetch_assoc($items)): ?>
          <tr>
            <td>
              <?php if ($m['image_url']): ?>
              <img src="<?= htmlspecialchars($m['image_url']) ?>" style="width:36px;height:36px;border-radius:8px;object-fit:cover;margin-right:8px;" onerror="this.style.display='none'">
              <?php endif; ?>
              <strong><?= htmlspecialchars($m['item_name']) ?></strong>
            </td>
            <td style="font-size:.8rem;"><?= htmlspecialchars($m['category_name'] ?? '—') ?></td>
            <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($m['price'],0) ?></td>
            <td>
              <?= $m['is_vegetarian'] ? '<span title="Veg">🌿</span>' : '' ?>
              <?= $m['is_bestseller'] ? '<span title="Bestseller">⭐</span>' : '' ?>
            </td>
            <td>
              <a href="?act=toggle&id=<?=$m['menu_id']?>" class="bs <?= $m['is_available'] ? 's-available' : 's-cancelled' ?>" style="text-decoration:none;cursor:pointer;" title="Click to toggle">
                <?= $m['is_available'] ? 'Available' : 'Hidden' ?>
              </a>
            </td>
            <td>
              <a href="?act=edit_item&id=<?=$m['menu_id']?>" class="act-btn act-edit">Edit</a>
              <a href="?act=del_item&id=<?=$m['menu_id']?>" class="act-btn act-del ms-1" onclick="return confirm('Delete <?= htmlspecialchars($m['item_name'],ENT_QUOTES) ?>?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
