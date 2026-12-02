# Upgrade Guide

## General

- এই package semantic versioning ফলো করে: breaking change হলে major (1.x → 2.0),
  নতুন feature হলে minor, bugfix হলে patch।
- প্রতিটি release-এর বিস্তারিত বর্ণনা [CHANGELOG.md](./CHANGELOG.md)-এ।

## 0.1.x

Initial release। এখন পর্যন্ত কোনো breaking change নেই।

### নতুন কিছু আপডেট করার সময় খেয়াল করুন

- যদি `vendor:publish` করে config নিয়েছিলেন, নতুন config key গুলোর জন্য
  `vendor:publish --tag=bkash-config` আবার চালিয়ে config merge করে নিন:
  `webhooks`, `payment_links`, `admin`।
- Database migration publish করতে:
  `php artisan vendor:publish --tag=bkash-migrations && php artisan migrate`।
