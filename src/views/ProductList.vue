<template>
  <div class="container my-5">
    <h2 class="text-center mb-4">เมนูสินค้า</h2>

    <!-- ส่วนเลือกโต๊ะ -->
    <div class="mb-4 text-center">
      <label class="me-2 fw-bold">เลือกโต๊ะ:</label>
      <select v-model="selectedTable" class="form-select d-inline-block w-auto">
        <option disabled value="">-- เลือกโต๊ะ --</option>
        <option v-for="table in tables" :key="table" :value="table">
          โต๊ะ {{ table }}
        </option>
      </select>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
      <button
        v-for="category in categories"
        :key="category.category_id"
        class="btn btn-sm"
        :class="selectedCategory === Number(category.category_id) ? 'btn-primary' : 'btn-outline-primary'"
        @click="selectedCategory = Number(category.category_id)"
      >
        {{ category.category_name }}
      </button>
      <button
        class="btn btn-sm"
        :class="selectedCategory === null ? 'btn-success' : 'btn-outline-success'"
        @click="selectedCategory = null"
      >
        ทั้งหมด
      </button>
    </div>

    <!-- แสดงสินค้า -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
      <div class="col" v-for="product in filteredProducts" :key="product.product_id">
        <div class="card shadow-sm h-100">
          <img
            v-if="product.image"
            :src="'http://localhost/project_MKshop/php_api/uploads/' + product.image"
            class="card-img-top menu-product-image"
            :alt="product.product_name"
          />
          <div class="card-body d-flex flex-column text-center p-2">
            <h6 class="card-title mb-1">{{ product.product_name }}</h6>
            <p class="card-text small mb-2">{{ product.price }} บาท</p>
            <button class="btn btn-success btn-sm mt-auto" @click="addToCart(product)">
              สั่งซื้อ
            </button>
          </div>
        </div>
      </div>
    </div>
    <p v-if="!loading && filteredProducts.length === 0" class="text-center text-muted mt-3">
      ไม่พบสินค้าในหมวดหมู่นี้
    </p>
    <div v-if="loading" class="text-center text-muted">กำลังโหลดสินค้า...</div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- แสดงตะกร้าสินค้า -->
    <div class="mt-5">
      <h4>🧺 ตะกร้าสินค้า (โต๊ะ {{ selectedTable || '-' }})</h4>

      <table class="table table-bordered align-middle" v-if="cart.length > 0">
        <thead class="table-light">
          <tr>
            <th>สินค้า</th>
            <th>ราคา</th>
            <th style="width:150px;">จำนวน</th>
            <th>รวม</th>
            <th>ลบ</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in cart" :key="index">
            <td>{{ item.product_name }}</td>
            <td>{{ item.price }}</td>
            <td class="text-center">
              <div class="d-flex justify-content-center align-items-center">
                <button
                  class="btn btn-sm btn-outline-secondary me-2"
                  @click="decreaseQty(item)"
                >
                  -
                </button>
                <span>{{ item.quantity }}</span>
                <button
                  class="btn btn-sm btn-outline-secondary ms-2"
                  @click="increaseQty(item)"
                >
                  +
                </button>
              </div>
            </td>
            <td>{{ (item.price * item.quantity).toFixed(2) }}</td>
            <td>
              <button
                class="btn btn-danger btn-sm"
                @click="removeFromCart(index)"
              >
                ลบ
              </button>
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" class="text-end fw-bold">รวมทั้งหมด</td>
            <td colspan="2" class="fw-bold">{{ totalPrice.toFixed(2) }} บาท</td>
          </tr>
        </tfoot>
      </table>

      <div v-else class="text-muted">ยังไม่มีสินค้าในตะกร้า</div>

      <!-- ปุ่มยืนยันสั่งซื้อ -->
      <div class="text-end mt-3" v-if="cart.length > 0">
        <button class="btn btn-primary" @click="submitOrder">
          ยืนยันการสั่งซื้อ
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from "vue";

export default {
  name: "ProductList",
  setup() {
    const products = ref([]); // เก็บข้อมูลสินค้า
    const categories = ref([]);
    const cart = ref([]); // เก็บรายการในตะกร้า
    const selectedCategory = ref(null);
    const selectedTable = ref(""); // โต๊ะที่เลือก
    const tables = [1, 2, 3, 4, 5]; // ตัวเลือกโต๊ะ
    const loading = ref(true);
    const error = ref(null);

    // ✅ ดึงข้อมูลสินค้า
    const fetchProducts = async () => {
      try {
        const response = await fetch(
          "http://localhost/project_MKshop/php_api/show_product.php"
        );
        if (!response.ok) {
          throw new Error("ไม่สามารถโหลดสินค้าได้");
        }
        const result = await response.json();
        if (result.success) {
          products.value = result.data;
        } else {
          error.value = result.message;
        }
      } catch (err) {
        error.value = err.message;
      } finally {
        loading.value = false;
      }
    };

    const fetchCategories = async () => {
      try {
        const response = await fetch(
          "http://localhost/project_MKshop/php_api/show_categories.php"
        );
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "ไม่สามารถโหลดหมวดหมู่สินค้าได้");
        }
        categories.value = result.data;
      } catch (err) {
        error.value = err.message;
      }
    };

    const filteredProducts = computed(() =>
      selectedCategory.value === null
        ? products.value.filter((product) => product.category_id !== null)
        : products.value.filter(
            (product) => Number(product.category_id) === selectedCategory.value
          )
    );

    // ✅ เพิ่มสินค้าเข้าตะกร้า
    const addToCart = (product) => {
      if (!selectedTable.value) {
        alert("⚠️ กรุณาเลือกโต๊ะก่อนสั่งสินค้า");
        return;
      }

      // ตรวจว่าสินค้ามีในตะกร้าแล้วหรือยัง
      const existing = cart.value.find(
        (item) => item.product_id === product.product_id
      );

      if (existing) {
        existing.quantity++;
      } else {
        // ✅ เพิ่มสินค้าใหม่เข้าตะกร้า
        cart.value.push({
          product_id: product.product_id,
          product_name: product.product_name,
          price: parseFloat(product.price),
          quantity: 1,
          
        });
      }

      // ✅ แจ้งเตือนเพิ่มสำเร็จ
      alert(`✅ เพิ่ม "${product.product_name}" ลงในตะกร้าสำเร็จ!`);
    };

    // ✅ เพิ่มจำนวนสินค้า
    const increaseQty = (item) => {
      item.quantity++;
    };

    // ✅ ลดจำนวนสินค้า
    const decreaseQty = (item) => {
      if (item.quantity > 1) {
        item.quantity--;
      } else {
        if (confirm("ต้องการลบสินค้านี้ออกจากตะกร้าหรือไม่?")) {
          const index = cart.value.indexOf(item);
          if (index !== -1) cart.value.splice(index, 1);
        }
      }
    };

    // ✅ ลบสินค้าออกจากตะกร้า
    const removeFromCart = (index) => {
      if (confirm("ยืนยันการลบสินค้านี้หรือไม่?")) {
        cart.value.splice(index, 1);
      }
    };

    // ✅ คำนวณราคารวมทั้งหมด
    const totalPrice = computed(() =>
      cart.value.reduce((sum, item) => sum + item.price * item.quantity, 0)
    );

    // ✅ ยืนยันการสั่งซื้อ
 // ✅ ยืนยันการสั่งซื้อ
const submitOrder = async () => {
  if (!selectedTable.value) {
    alert("⚠️ กรุณาเลือกโต๊ะก่อนสั่งสินค้า");
    return;
  }

  if (cart.value.length === 0) {
    alert("⚠️ กรุณาเพิ่มสินค้าในตะกร้าก่อนสั่งซื้อ");
    return;
  }

  const orderData = {
    table_no: selectedTable.value,
    items: cart.value.map((item) => ({
      product_id: item.product_id,
      product_name: item.product_name,
      quantity: item.quantity,
      price: item.price,
    })),
    total: totalPrice.value,
  };

  try {
    const response = await fetch(
      "http://localhost/project_MKshop/php_api/order.php",
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(orderData),
      }
    );

    const result = await response.json();

    if (result.success) {
      alert("✅ สั่งซื้อสำเร็จ!");
      cart.value = []; // ล้างตะกร้า
    } else {
      alert("❌ " + result.message);
    }
  } catch (error) {
    alert("เกิดข้อผิดพลาด: " + error.message);
  }
};


    // โหลดข้อมูลสินค้าทันทีเมื่อหน้าเริ่มต้น
    onMounted(() => {
      fetchProducts();
      fetchCategories();
    });

    return {
      products,
      categories,
      selectedCategory,
      filteredProducts,
      cart,
      selectedTable,
      tables,
      totalPrice,
      addToCart,
      increaseQty,
      decreaseQty,
      removeFromCart,
      submitOrder,
      loading,
      error,
    };
  },
};
</script>

<style scoped>
.menu-product-image {
  height: 140px;
  object-fit: cover;
}
</style>
