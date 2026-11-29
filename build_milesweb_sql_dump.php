<?php

/**
 * Build a robust, production-grade SQL dump for MilesWeb (cPanel / MySQL / MariaDB)
 * containing all product catalog tables and verified data for NubiBill ERP.
 */
$inputFile = __DIR__.'/database/product_data.sql';
$outputFile = __DIR__.'/database/milesweb_product_catalogue_dump.sql';

if (! file_exists($inputFile)) {
    exit("Source file {$inputFile} not found.\n");
}

echo "Reading source {$inputFile}...\n";

// Table schemas matching Laravel migrations exactly
$tableSchemas = [
    'central_product_master_verified' => "CREATE TABLE IF NOT EXISTS `central_product_master_verified` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `central_product_master_verified_business_id_index` (`business_id`),
  KEY `central_product_master_verified_outlet_id_index` (`outlet_id`),
  KEY `central_product_master_verified_tenant_id_index` (`tenant_id`),
  KEY `central_product_master_verified_product_id_index` (`product_id`),
  KEY `central_product_master_verified_status_index` (`status`),
  KEY `central_product_master_verified_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_categories' => "CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_categories_business_id_index` (`business_id`),
  KEY `product_categories_outlet_id_index` (`outlet_id`),
  KEY `product_categories_tenant_id_index` (`tenant_id`),
  KEY `product_categories_product_id_index` (`product_id`),
  KEY `product_categories_status_index` (`status`),
  KEY `product_categories_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_subcategories' => "CREATE TABLE IF NOT EXISTS `product_subcategories` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_subcategories_business_id_index` (`business_id`),
  KEY `product_subcategories_outlet_id_index` (`outlet_id`),
  KEY `product_subcategories_tenant_id_index` (`tenant_id`),
  KEY `product_subcategories_product_id_index` (`product_id`),
  KEY `product_subcategories_status_index` (`status`),
  KEY `product_subcategories_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'brands' => "CREATE TABLE IF NOT EXISTS `brands` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `brands_business_id_index` (`business_id`),
  KEY `brands_outlet_id_index` (`outlet_id`),
  KEY `brands_tenant_id_index` (`tenant_id`),
  KEY `brands_product_id_index` (`product_id`),
  KEY `brands_status_index` (`status`),
  KEY `brands_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'units' => "CREATE TABLE IF NOT EXISTS `units` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `symbol` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_fractional` tinyint(1) NOT NULL DEFAULT '0',
  `decimal_precision` tinyint unsigned NOT NULL DEFAULT '0',
  `measurement_dimension` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `units_business_id_index` (`business_id`),
  KEY `units_outlet_id_index` (`outlet_id`),
  KEY `units_tenant_id_index` (`tenant_id`),
  KEY `units_product_id_index` (`product_id`),
  KEY `units_status_index` (`status`),
  KEY `units_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_attributes' => "CREATE TABLE IF NOT EXISTS `product_attributes` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SYSTEM',
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `payload` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `category_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attribute_key` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '100',
  PRIMARY KEY (`id`),
  KEY `product_attributes_business_id_index` (`business_id`),
  KEY `product_attributes_category_id_index` (`category_id`),
  KEY `product_attributes_attribute_key_index` (`attribute_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_attribute_options' => "CREATE TABLE IF NOT EXISTS `product_attribute_options` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SYSTEM',
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `payload` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `category_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attribute_key` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '100',
  PRIMARY KEY (`id`),
  KEY `product_attribute_options_business_id_index` (`business_id`),
  KEY `product_attribute_options_category_id_index` (`category_id`),
  KEY `product_attribute_options_attribute_key_index` (`attribute_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'subcategory_attribute_templates' => "CREATE TABLE IF NOT EXISTS `subcategory_attribute_templates` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subcategory_attribute_templates_business_id_index` (`business_id`),
  KEY `subcategory_attribute_templates_outlet_id_index` (`outlet_id`),
  KEY `subcategory_attribute_templates_tenant_id_index` (`tenant_id`),
  KEY `subcategory_attribute_templates_product_id_index` (`product_id`),
  KEY `subcategory_attribute_templates_status_index` (`status`),
  KEY `subcategory_attribute_templates_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_catalogue_releases' => "CREATE TABLE IF NOT EXISTS `product_catalogue_releases` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_catalogue_releases_business_id_index` (`business_id`),
  KEY `product_catalogue_releases_outlet_id_index` (`outlet_id`),
  KEY `product_catalogue_releases_tenant_id_index` (`tenant_id`),
  KEY `product_catalogue_releases_product_id_index` (`product_id`),
  KEY `product_catalogue_releases_scope_type_index` (`scope_type`),
  KEY `product_catalogue_releases_status_index` (`status`),
  KEY `product_catalogue_releases_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'products' => "CREATE TABLE IF NOT EXISTS `products` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `master_product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_name` text COLLATE utf8mb4_unicode_ci,
  `brand_name` text COLLATE utf8mb4_unicode_ci,
  `category_name` text COLLATE utf8mb4_unicode_ci,
  `subcategory_name` text COLLATE utf8mb4_unicode_ci,
  `pack_sizes` text COLLATE utf8mb4_unicode_ci,
  `finish` text COLLATE utf8mb4_unicode_ci,
  `colour` text COLLATE utf8mb4_unicode_ci,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image_url` text COLLATE utf8mb4_unicode_ci,
  `base_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_conversion_factor` decimal(16,6) NOT NULL DEFAULT '1.000000',
  `default_sales_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sales_conversion_factor` decimal(16,6) NOT NULL DEFAULT '1.000000',
  `purchase_price_per_unit` bigint DEFAULT NULL,
  `selling_price_per_unit` bigint DEFAULT NULL,
  `allow_fractional_quantity` tinyint(1) NOT NULL DEFAULT '0',
  `allow_manual_unit_override` tinyint(1) NOT NULL DEFAULT '0',
  `unit_display_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_symbol` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inventory_behaviour` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SEPARATE_VARIANT',
  `default_purchase_option_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_multiple_purchase_options` tinyint(1) NOT NULL DEFAULT '1',
  `allow_multiple_sales_options` tinyint(1) NOT NULL DEFAULT '0',
  `track_stock` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_master_product_id_unique` (`master_product_id`),
  KEY `products_business_id_index` (`business_id`),
  KEY `products_outlet_id_index` (`outlet_id`),
  KEY `products_tenant_id_index` (`tenant_id`),
  KEY `products_product_id_index` (`product_id`),
  KEY `products_status_index` (`status`),
  KEY `products_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_variants' => "CREATE TABLE IF NOT EXISTS `product_variants` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `base_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_conversion_factor` decimal(16,6) NOT NULL DEFAULT '1.000000',
  `default_sales_unit_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sales_conversion_factor` decimal(16,6) NOT NULL DEFAULT '1.000000',
  `purchase_price_per_unit` bigint DEFAULT NULL,
  `selling_price_per_unit` bigint DEFAULT NULL,
  `allow_fractional_quantity` tinyint(1) NOT NULL DEFAULT '0',
  `allow_manual_unit_override` tinyint(1) NOT NULL DEFAULT '0',
  `unit_display_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_symbol` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_variants_business_id_index` (`business_id`),
  KEY `product_variants_outlet_id_index` (`outlet_id`),
  KEY `product_variants_tenant_id_index` (`tenant_id`),
  KEY `product_variants_product_id_index` (`product_id`),
  KEY `product_variants_status_index` (`status`),
  KEY `product_variants_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'product_purchase_options' => "CREATE TABLE IF NOT EXISTS `product_purchase_options` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `variant_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `option_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `option_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PURCHASE',
  `conversion_factor` decimal(14,4) NOT NULL DEFAULT '1.0000',
  `conversion_unit_id` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_price` bigint NOT NULL DEFAULT '0',
  `default_selling_price` bigint DEFAULT NULL,
  `diameter_mm` decimal(8,2) DEFAULT NULL,
  `length_metre` decimal(8,2) DEFAULT NULL,
  `weight_per_piece_kg` decimal(10,4) DEFAULT NULL,
  `barcode` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_purchase_options_business_id_index` (`business_id`),
  KEY `product_purchase_options_product_id_index` (`product_id`),
  KEY `product_purchase_options_variant_id_index` (`variant_id`),
  KEY `product_purchase_options_barcode_index` (`barcode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'outlet_products' => "CREATE TABLE IF NOT EXISTS `outlet_products` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `outlet_products_business_id_index` (`business_id`),
  KEY `outlet_products_outlet_id_index` (`outlet_id`),
  KEY `outlet_products_tenant_id_index` (`tenant_id`),
  KEY `outlet_products_product_id_index` (`product_id`),
  KEY `outlet_products_status_index` (`status`),
  KEY `outlet_products_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'hsn_codes' => "CREATE TABLE IF NOT EXISTS `hsn_codes` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hsn_codes_business_id_index` (`business_id`),
  KEY `hsn_codes_outlet_id_index` (`outlet_id`),
  KEY `hsn_codes_tenant_id_index` (`tenant_id`),
  KEY `hsn_codes_product_id_index` (`product_id`),
  KEY `hsn_codes_status_index` (`status`),
  KEY `hsn_codes_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'pack_sizes' => "CREATE TABLE IF NOT EXISTS `pack_sizes` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pack_sizes_business_id_index` (`business_id`),
  KEY `pack_sizes_outlet_id_index` (`outlet_id`),
  KEY `pack_sizes_tenant_id_index` (`tenant_id`),
  KEY `pack_sizes_product_id_index` (`product_id`),
  KEY `pack_sizes_status_index` (`status`),
  KEY `pack_sizes_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'stock_balances' => "CREATE TABLE IF NOT EXISTS `stock_balances` (
  `id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `outlet_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `variant_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity_on_hand` decimal(12,3) NOT NULL DEFAULT '0.000',
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `inventory_behaviour` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_balances_business_id_index` (`business_id`),
  KEY `stock_balances_outlet_id_index` (`outlet_id`),
  KEY `stock_balances_product_id_index` (`product_id`),
  KEY `stock_balances_variant_id_index` (`variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'business_types' => "CREATE TABLE IF NOT EXISTS `business_types` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `business_types_business_id_index` (`business_id`),
  KEY `business_types_outlet_id_index` (`outlet_id`),
  KEY `business_types_tenant_id_index` (`tenant_id`),
  KEY `business_types_product_id_index` (`product_id`),
  KEY `business_types_status_index` (`status`),
  KEY `business_types_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'business_sub_types' => "CREATE TABLE IF NOT EXISTS `business_sub_types` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `business_sub_types_business_id_index` (`business_id`),
  KEY `business_sub_types_outlet_id_index` (`outlet_id`),
  KEY `business_sub_types_tenant_id_index` (`tenant_id`),
  KEY `business_sub_types_product_id_index` (`product_id`),
  KEY `business_sub_types_status_index` (`status`),
  KEY `business_sub_types_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'businesses' => "CREATE TABLE IF NOT EXISTS `businesses` (
  `id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `businesses_business_id_index` (`business_id`),
  KEY `businesses_outlet_id_index` (`outlet_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'outlets' => "CREATE TABLE IF NOT EXISTS `outlets` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `outlets_business_id_index` (`business_id`),
  KEY `outlets_outlet_id_index` (`outlet_id`),
  KEY `outlets_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'business_name_reservations' => "CREATE TABLE IF NOT EXISTS `business_name_reservations` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outlet_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `business_name_reservations_business_id_index` (`business_id`),
  KEY `business_name_reservations_outlet_id_index` (`outlet_id`),
  KEY `business_name_reservations_tenant_id_index` (`tenant_id`),
  KEY `business_name_reservations_product_id_index` (`product_id`),
  KEY `business_name_reservations_status_index` (`status`),
  KEY `business_name_reservations_is_deleted_index` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

    'app_config' => "CREATE TABLE IF NOT EXISTS `app_config` (
  `id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `payload` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `app_config_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
];

$out = fopen($outputFile, 'w');

// File header
fwrite($out, "-- =========================================================================\n");
fwrite($out, "-- NUBIBILL ERP - PRODUCTION PRODUCT CATALOGUE DUMP (FOR MILESWEB / CPANEL)\n");
fwrite($out, "-- Compatible with MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.2+\n");
fwrite($out, '-- Generated: '.date('Y-m-d H:i:s')."\n");
fwrite($out, "-- Safe for fresh databases, re-imports, and existing databases.\n");
fwrite($out, "-- =========================================================================\n\n");

fwrite($out, "SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;\n");
fwrite($out, "SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
fwrite($out, "SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, AUTOCOMMIT=0;\n");
fwrite($out, "START TRANSACTION;\n");
fwrite($out, "SET NAMES utf8mb4;\n\n");

// Write all table DDLs
foreach ($tableSchemas as $tableName => $ddl) {
    fwrite($out, "-- --------------------------------------------------------\n");
    fwrite($out, "-- Table structure for `{$tableName}`\n");
    fwrite($out, "-- --------------------------------------------------------\n");
    fwrite($out, $ddl."\n\n");
}

echo "DDL written. Now processing data from product_data.sql...\n";

// Open source product_data.sql and process data sections
$src = fopen($inputFile, 'r');
$currentTable = '';
$inData = false;
$buffer = '';

// Helper to escape values for SQL
function sqlVal($val)
{
    if ($val === null) {
        return 'NULL';
    }
    if (is_numeric($val) && ! is_string($val)) {
        return $val;
    }

    return "'".addcslashes($val, "\0..\37'\\")."'";
}

// Read line by line from source product_data.sql
$tableRows = [];

while (($line = fgets($src)) !== false) {
    if (preg_match('/^-- Data for table `([^`]+)`/', $line, $matches)) {
        $currentTable = $matches[1];
        $inData = true;

        continue;
    }

    if ($inData) {
        if (strpos($line, 'SET FOREIGN_KEY_CHECKS=1') !== false) {
            break;
        }
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '--') === 0) {
            continue;
        }

        // Collect INSERT statements or row blocks
        $buffer .= $line;
        if (strpos($trimmed, ';') !== false) {
            // Buffer contains a complete statement for $currentTable
            if (! isset($tableRows[$currentTable])) {
                $tableRows[$currentTable] = [];
            }
            $tableRows[$currentTable][] = $buffer;
            $buffer = '';
        }
    }
}
fclose($src);

echo 'Found data sections for '.count($tableRows)." tables in source.\n";

// Helper to strip any tenant/business specific rows from an INSERT statement block
function cleanStatementBlock($stmtBlock)
{
    if (strpos($stmtBlock, 'BUS-TMOMIA2JW637') === false &&
        strpos($stmtBlock, '01a19c62-e6a2-72c2-8a68-d10d84f50d3a') === false &&
        strpos($stmtBlock, 'PROD-ICBT3PA9HXUFWQ2VINVAEXY0') === false) {
        return $stmtBlock;
    }

    $lines = explode("\n", $stmtBlock);
    $header = '';
    $footer = '';
    $rows = [];

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if (strpos($trimmed, 'INSERT INTO') === 0) {
            $header = $line;
        } elseif (strpos($trimmed, 'ON DUPLICATE KEY UPDATE') === 0) {
            $footer = $line;
        } elseif ($trimmed === '' || $trimmed === ';') {
            continue;
        } elseif (strpos($line, 'BUS-TMOMIA2JW637') !== false ||
                  strpos($line, '01a19c62-e6a2-72c2-8a68-d10d84f50d3a') !== false ||
                  strpos($line, 'PROD-ICBT3PA9HXUFWQ2VINVAEXY0') !== false) {
            // Skip this tenant/store-specific row
            continue;
        } else {
            $row = rtrim($line, " ,\r\n");
            if (! empty($row)) {
                $rows[] = $row;
            }
        }
    }

    if (empty($rows)) {
        return null;
    }

    return $header."\n".implode(",\n", $rows)."\n".($footer ?: ';');
}

// Tables to output in correct dependency order
// Note: product_variants, outlet_products, stock_balances are created as empty schemas
// without any user/store-specific data.
$orderedTables = [
    'central_product_master_verified',
    'product_categories',
    'product_subcategories',
    'brands',
    'units',
    'product_attributes',
    'product_attribute_options',
    'subcategory_attribute_templates',
    'product_catalogue_releases',
    'products',
];

foreach ($orderedTables as $tbl) {
    if (empty($tableRows[$tbl])) {
        echo "No data found for {$tbl}, skipping data write.\n";

        continue;
    }

    // Clean statement blocks to remove any tenant/store-specific rows
    $cleanBlocks = [];
    foreach ($tableRows[$tbl] as $stmtBlock) {
        $cleaned = cleanStatementBlock($stmtBlock);
        if ($cleaned !== null) {
            $cleanBlocks[] = $cleaned;
        }
    }

    if (empty($cleanBlocks)) {
        continue;
    }

    fwrite($out, "-- --------------------------------------------------------\n");
    fwrite($out, "-- Data for table `{$tbl}`\n");
    fwrite($out, "-- --------------------------------------------------------\n");

    echo "Processing data for table: {$tbl} (".count($cleanBlocks)." statement blocks)...\n";

    if ($tbl === 'units') {
        $unitsCount = 0;
        foreach ($cleanBlocks as $stmtBlock) {
            preg_match_all('/\(\s*\'([^\']+)\',\s*(NULL|\'[^\']*\'),\s*(NULL|\'[^\']*\'),\s*(NULL|\'[^\']*\'),\s*(NULL|\'[^\']*\'),\s*(NULL|\'[^\']*\'),\s*\'([^\']+)\',\s*([0-1]),\s*(\'.*?\'),\s*\'([^\']+)\',\s*\'([^\']+)\'\)/s', $stmtBlock, $rowMatches, PREG_SET_ORDER);

            if (! empty($rowMatches)) {
                fwrite($out, "INSERT INTO `units` (`id`, `code`, `name`, `display_name`, `symbol`, `allow_fractional`, `decimal_precision`, `measurement_dimension`, `document_path`, `business_id`, `outlet_id`, `tenant_id`, `product_id`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
                $firstRow = true;
                foreach ($rowMatches as $rm) {
                    $uId = $rm[1];
                    $docPath = $rm[2];
                    $busId = $rm[3];
                    $outletId = $rm[4];
                    $tenantId = $rm[5];
                    $prodId = $rm[6];
                    $status = $rm[7];
                    $isDeleted = $rm[8];
                    $payloadStr = stripslashes(trim($rm[9], "'"));
                    $createdAt = $rm[10];
                    $updatedAt = $rm[11];

                    $payload = json_decode($payloadStr, true) ?: [];
                    $fields = $payload['fields'] ?? [];

                    $code = $fields['code'] ?? strtolower($uId);
                    $name = $fields['name'] ?? $fields['unitName'] ?? $uId;
                    $displayName = $fields['displayName'] ?? $fields['unitDisplayName'] ?? $name;
                    $symbol = $fields['symbol'] ?? $fields['unitSymbol'] ?? $name;
                    $allowFrac = ! empty($fields['allowFractional']) ? 1 : 0;
                    $prec = isset($fields['precision']) ? (int) $fields['precision'] : (isset($fields['decimalPrecision']) ? (int) $fields['decimalPrecision'] : 0);
                    $dim = $fields['measurementDimension'] ?? 'COUNT';

                    if (! $firstRow) {
                        fwrite($out, ",\n");
                    }
                    $firstRow = false;

                    fwrite($out, '  ('.
                        sqlVal($uId).', '.
                        sqlVal($code).', '.
                        sqlVal($name).', '.
                        sqlVal($displayName).', '.
                        sqlVal($symbol).', '.
                        $allowFrac.', '.
                        $prec.', '.
                        sqlVal($dim).', '.
                        $docPath.', '.
                        $busId.', '.
                        $outletId.', '.
                        $tenantId.', '.
                        $prodId.', '.
                        sqlVal($status).', '.
                        $isDeleted.', '.
                        sqlVal(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).', '.
                        sqlVal($createdAt).', '.
                        sqlVal($updatedAt).
                    ')');
                    $unitsCount++;
                }
                fwrite($out, "\nON DUPLICATE KEY UPDATE `code`=VALUES(`code`), `name`=VALUES(`name`), `display_name`=VALUES(`display_name`), `symbol`=VALUES(`symbol`), `allow_fractional`=VALUES(`allow_fractional`), `decimal_precision`=VALUES(`decimal_precision`), `measurement_dimension`=VALUES(`measurement_dimension`), `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");
            } else {
                fwrite($out, $stmtBlock."\n\n");
            }
        }
        echo "Enriched {$unitsCount} units records.\n";
    } else {
        foreach ($cleanBlocks as $stmtBlock) {
            fwrite($out, $stmtBlock."\n\n");
        }
    }
}

// --------------------------------------------------------
// Add standard HSN Codes & Pack Sizes so product master API never crashes!
// --------------------------------------------------------
echo "Adding standard HSN Codes & Pack Sizes...\n";

$nowStr = date('Y-m-d H:i:s');
$nowIso = date('c');

$standardHsns = [
    ['id' => 'SYS_HSN_3208', 'code' => '3208', 'desc' => 'Paints & Varnishes (Synthetic Polymers in non-aqueous medium)', 'gst' => 1800],
    ['id' => 'SYS_HSN_3209', 'code' => '3209', 'desc' => 'Paints & Varnishes (Synthetic Polymers in aqueous medium - Emulsions & Distempers)', 'gst' => 1800],
    ['id' => 'SYS_HSN_3210', 'code' => '3210', 'desc' => 'Other Paints & Varnishes; Prepared Water Pigments', 'gst' => 1800],
    ['id' => 'SYS_HSN_3214', 'code' => '3214', 'desc' => 'Glaziers Putty, Grafting Putty, Wall Putty, Resin Cements', 'gst' => 1800],
    ['id' => 'SYS_HSN_3824', 'code' => '3824', 'desc' => 'Waterproofing Compounds, Chemical Additives & Binders', 'gst' => 1800],
    ['id' => 'SYS_HSN_6802', 'code' => '6802', 'desc' => 'Worked Monumental or Building Stone, Granite & Marble', 'gst' => 1800],
    ['id' => 'SYS_HSN_2517', 'code' => '2517', 'desc' => 'Pebbles, Gravel, Broken or Crushed Stone', 'gst' => 500],
    ['id' => 'SYS_HSN_2523', 'code' => '2523', 'desc' => 'Portland Cement, Aluminous Cement & Slag Cement', 'gst' => 2800],
    ['id' => 'SYS_HSN_7318', 'code' => '7318', 'desc' => 'Screws, Bolts, Nuts, Rivets & Washers', 'gst' => 1800],
    ['id' => 'SYS_HSN_8205', 'code' => '8205', 'desc' => 'Hand Tools, Brushes, Rollers & Painting Accessories', 'gst' => 1800],
];

fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "-- Data for table `hsn_codes`\n");
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "INSERT INTO `hsn_codes` (`id`, `document_path`, `business_id`, `outlet_id`, `tenant_id`, `product_id`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
$first = true;
foreach ($standardHsns as $h) {
    if (! $first) {
        fwrite($out, ",\n");
    }
    $first = false;
    $p = json_encode([
        '_documentId' => $h['id'],
        'fields' => [
            'hsnCodeId' => $h['id'],
            'hsnCode' => $h['code'],
            'description' => $h['desc'],
            'gstRateBps' => $h['gst'],
            'defaultGstRateBps' => $h['gst'],
            'scopeType' => 'SYSTEM',
            'status' => 'ACTIVE',
            'createdAt' => $nowIso,
            'updatedAt' => $nowIso,
        ],
    ], JSON_UNESCAPED_SLASHES);
    fwrite($out, '  ('.sqlVal($h['id']).', '.sqlVal("hsn_codes/{$h['id']}").", NULL, NULL, NULL, NULL, 'ACTIVE', 0, ".sqlVal($p).', '.sqlVal($nowStr).', '.sqlVal($nowStr).')');
}
fwrite($out, "\nON DUPLICATE KEY UPDATE `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");

$standardPacks = [
    ['id' => 'SYS_PACK_50ML', 'size' => 0.05, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_100ML', 'size' => 0.1, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_200ML', 'size' => 0.2, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_500ML', 'size' => 0.5, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_1L', 'size' => 1, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_4L', 'size' => 4, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_10L', 'size' => 10, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_20L', 'size' => 20, 'unit' => 'SYS_UNIT_LITRE'],
    ['id' => 'SYS_PACK_500G', 'size' => 0.5, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_1KG', 'size' => 1, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_2KG', 'size' => 2, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_5KG', 'size' => 5, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_10KG', 'size' => 10, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_20KG', 'size' => 20, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_25KG', 'size' => 25, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_50KG', 'size' => 50, 'unit' => 'SYS_UNIT_KG'],
    ['id' => 'SYS_PACK_1PC', 'size' => 1, 'unit' => 'SYS_UNIT_PIECE'],
    ['id' => 'SYS_PACK_1BOX', 'size' => 1, 'unit' => 'SYS_UNIT_BOX'],
    ['id' => 'SYS_PACK_1SET', 'size' => 1, 'unit' => 'SYS_UNIT_SET'],
];

fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "-- Data for table `pack_sizes`\n");
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "INSERT INTO `pack_sizes` (`id`, `document_path`, `business_id`, `outlet_id`, `tenant_id`, `product_id`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
$first = true;
foreach ($standardPacks as $ps) {
    if (! $first) {
        fwrite($out, ",\n");
    }
    $first = false;
    $p = json_encode([
        '_documentId' => $ps['id'],
        'fields' => [
            'packSizeId' => $ps['id'],
            'size' => $ps['size'],
            'unitId' => $ps['unit'],
            'scopeType' => 'SYSTEM',
            'status' => 'ACTIVE',
            'createdAt' => $nowIso,
            'updatedAt' => $nowIso,
        ],
    ], JSON_UNESCAPED_SLASHES);
    fwrite($out, '  ('.sqlVal($ps['id']).', '.sqlVal("pack_sizes/{$ps['id']}").", NULL, NULL, NULL, NULL, 'ACTIVE', 0, ".sqlVal($p).', '.sqlVal($nowStr).', '.sqlVal($nowStr).')');
}
fwrite($out, "\nON DUPLICATE KEY UPDATE `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");

// --------------------------------------------------------
// Add system Business Types & Business Sub-Types (Outlet Types)
// Essential for Business onboarding and Outlet creation!
// --------------------------------------------------------
echo "Adding system Business Types & Outlet Sub-Types...\n";

$businessTypes = [
    [
        'id' => 'BT-HARDWARE',
        'name' => 'Hardware',
        'description' => 'Hardware-related businesses',
        'displayOrder' => 1,
    ],
    [
        'id' => 'BT-GARMENTS',
        'name' => 'Garments',
        'description' => 'Garments and textile-related businesses',
        'displayOrder' => 2,
    ],
    [
        'id' => 'BT-TILES',
        'name' => 'Tiles',
        'description' => 'Tiles and flooring-related businesses',
        'displayOrder' => 3,
    ],
    [
        'id' => 'BT-ELECTRICAL',
        'name' => 'Electrical',
        'description' => 'Electrical goods and services',
        'displayOrder' => 4,
    ],
    [
        'id' => 'BT-FURNITURE',
        'name' => 'Furniture',
        'description' => 'Furniture-related businesses',
        'displayOrder' => 5,
    ],
];

fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "-- Data for table `business_types`\n");
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "INSERT INTO `business_types` (`id`, `document_path`, `business_id`, `outlet_id`, `tenant_id`, `product_id`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
$first = true;
foreach ($businessTypes as $bt) {
    if (! $first) {
        fwrite($out, ",\n");
    }
    $first = false;
    $p = json_encode([
        '_documentId' => $bt['id'],
        '_documentPath' => "business_types/{$bt['id']}",
        'fields' => [
            'id' => $bt['id'],
            'name' => $bt['name'],
            'isActive' => true,
            'description' => $bt['description'],
            'displayOrder' => $bt['displayOrder'],
        ],
    ], JSON_UNESCAPED_SLASHES);
    fwrite($out, '  ('.sqlVal($bt['id']).', '.sqlVal("business_types/{$bt['id']}").", NULL, NULL, NULL, NULL, 'active', 0, ".sqlVal($p).', '.sqlVal($nowStr).', '.sqlVal($nowStr).')');
}
fwrite($out, "\nON DUPLICATE KEY UPDATE `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");

$businessSubTypes = [
    [
        'id' => 'BST-PAINTS',
        'name' => 'Paints',
        'businessTypeId' => 'BT-HARDWARE',
        'description' => 'Paint and colour products',
        'displayOrder' => 1,
    ],
    [
        'id' => 'BST-PIPES',
        'name' => 'Pipes',
        'businessTypeId' => 'BT-HARDWARE',
        'description' => 'Pipes and plumbing products',
        'displayOrder' => 2,
    ],
    [
        'id' => 'BST-CONSTRUCTION-HARDWARE',
        'name' => 'Construction Hardware',
        'businessTypeId' => 'BT-HARDWARE',
        'description' => 'Construction and hardware materials',
        'displayOrder' => 3,
    ],
    [
        'id' => 'BST-FLOORING',
        'name' => 'Flooring',
        'businessTypeId' => 'BT-TILES',
        'description' => 'Flooring and tile-related products',
        'displayOrder' => 1,
    ],
    [
        'id' => 'BST-APPAREL',
        'name' => 'Apparel',
        'businessTypeId' => 'BT-GARMENTS',
        'description' => 'Apparel and clothing',
        'displayOrder' => 1,
    ],
    [
        'id' => 'BST-TEXTILE',
        'name' => 'Textile',
        'businessTypeId' => 'BT-GARMENTS',
        'description' => 'Textile products',
        'displayOrder' => 2,
    ],
];

fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "-- Data for table `business_sub_types` (Outlet Types)\n");
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "INSERT INTO `business_sub_types` (`id`, `document_path`, `business_id`, `outlet_id`, `tenant_id`, `product_id`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
$first = true;
foreach ($businessSubTypes as $bst) {
    if (! $first) {
        fwrite($out, ",\n");
    }
    $first = false;
    $p = json_encode([
        '_documentId' => $bst['id'],
        '_documentPath' => "business_sub_types/{$bst['id']}",
        'fields' => [
            'id' => $bst['id'],
            'name' => $bst['name'],
            'businessTypeId' => $bst['businessTypeId'],
            'isActive' => true,
            'description' => $bst['description'],
            'displayOrder' => $bst['displayOrder'],
        ],
    ], JSON_UNESCAPED_SLASHES);
    fwrite($out, '  ('.sqlVal($bst['id']).', '.sqlVal("business_sub_types/{$bst['id']}").", NULL, NULL, NULL, NULL, 'active', 0, ".sqlVal($p).', '.sqlVal($nowStr).', '.sqlVal($nowStr).')');
}
fwrite($out, "\nON DUPLICATE KEY UPDATE `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");

// System App Config
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "-- Data for table `app_config`\n");
fwrite($out, "-- --------------------------------------------------------\n");
fwrite($out, "INSERT INTO `app_config` (`id`, `document_path`, `is_active`, `status`, `is_deleted`, `payload`, `created_at`, `updated_at`) VALUES\n");
$appConfigPayload = json_encode([
    '_documentId' => 'system',
    '_documentPath' => 'app_config/system',
    'fields' => [
        'isActive' => true,
        'status' => 'active',
        'maintenanceMessage' => null,
    ],
], JSON_UNESCAPED_SLASHES);
fwrite($out, "  ('system', 'app_config/system', 1, 'active', 0, ".sqlVal($appConfigPayload).', '.sqlVal($nowStr).', '.sqlVal($nowStr).")\n");
fwrite($out, "ON DUPLICATE KEY UPDATE `is_active`=VALUES(`is_active`), `payload`=VALUES(`payload`), `updated_at`=VALUES(`updated_at`);\n\n");

// Commit and re-enable checks
fwrite($out, "COMMIT;\n");
fwrite($out, "SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;\n");
fwrite($out, "SET SQL_MODE=@OLD_SQL_MODE;\n");
fwrite($out, "SET AUTOCOMMIT=@OLD_AUTOCOMMIT;\n\n");
fwrite($out, "-- =========================================================================\n");
fwrite($out, "-- END OF PRODUCT CATALOGUE DUMP\n");
fwrite($out, "-- =========================================================================\n");

fclose($out);

echo "Successfully created {$outputFile} (".round(filesize($outputFile) / 1024 / 1024, 2)." MB)!\n";
