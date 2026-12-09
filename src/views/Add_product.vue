<template>
  <div class="container mt-4 col-md-4 bg-body-secondary ">
    <h2 class="text-center mb-3">เพิ่มสินค้า</h2>
    <form @submit.prevent="addProduct">
      <div class="mb-2">
        <input type="text" v-model="product.product_name" class="form-control" placeholder="ชื่อสินค้า" required />
      </div>
      <div class="mb-2">
        <textarea v-model="product.description" class="form-control" placeholder="รายละเอียด" rows="3" required></textarea>
      </div>
      <div class="mb-2">
        <input type="number" v-model="product.price" class="form-control" placeholder="ราคา" required />
      </div>
      <div class="mb-2">
        <input type="number" v-model="product.stock" class="form-control" placeholder="จำนวน" required />
      </div>
      <div class="mb-2">
        <select v-model="product.category_id" class="form-select" required>
          <option disabled value="">-- เลือกหมวดหมู่สินค้า --</option>
          <option v-for="category in categories" :key="category.category_id" :value="category.category_id">
            {{ category.category_name }}
          </option>
        </select>
      </div>
      <div class="mb-2">
     <!-- ใช้ @change อ่านไฟล์ -->
        <input type="file" @change="onFileChange" ref="fileInput" required />
      </div>
      
      <div class="text-center mt-4 ">
      <button type="submit" class="btn btn-primary mb-4">บันทึก</button> &nbsp;
      <button type="reset" class="btn btn-secondary mb-4">ยกเลิก</button>
      </div>
    </form>

    <div v-if="message" class="alert alert-info mt-3">
      {{ message }}
    </div>
  </div>
</template>


<script>
export default {
  data() {
    return {
      product: {
        product_name: "",
        description: "",
        price: "",
        stock: "",
        category_id: "",
        image: null, // เก็บไฟล์ object
      },
      categories: [],
      message: "",
    };
  },
  async mounted() {
    try {
      const response = await fetch("http://localhost/project_MKshop/php_api/show_categories.php");
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "ไม่สามารถโหลดหมวดหมู่สินค้าได้");
      }
      this.categories = result.data;
    } catch (err) {
      this.message = "เกิดข้อผิดพลาด: " + err.message;
    }
  },
  methods: {
    onFileChange(e) {
      this.product.image = e.target.files[0];
    },
    async addProduct() {
      try {
        // ใช้ FormData สำหรับส่ง text + file
        const formData = new FormData();
        formData.append("product_name", this.product.product_name);
        formData.append("description", this.product.description);
        formData.append("price", this.product.price);
        formData.append("stock", this.product.stock);
        formData.append("category_id", this.product.category_id);
        formData.append("image", this.product.image);

        const res = await fetch("http://localhost/project_MKshop/php_api/add_product.php", {
          method: "POST",
          body: formData, // ❌ ห้ามใส่ Content-Type เดี๋ยว browser จะจัดการเอง
        });

        const data = await res.json();
        this.message = data.message;

        if (data.success) {
          // ✅ เคลียร์ข้อมูล
          this.product = { product_name: "", description: "", price: "", stock: "", category_id: "", image: null };
          this.$refs.fileInput.value = "";
        }
      } catch (err) {
        this.message = "เกิดข้อผิดพลาด: " + err.message;
      }
    },
  },
};
</script>