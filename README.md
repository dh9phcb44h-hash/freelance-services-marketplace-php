# Freelance Services Marketplace - PHP & MySQL

## Overview
BaselHub is a freelance services marketplace web application built with PHP, MySQL, HTML, and CSS.

The system connects clients who need digital services with freelancers who offer services across categories such as development, design, writing, marketing, and business support. It supports user authentication, role-based navigation, service browsing, freelancer service management, shopping cart functionality, and order handling.

This project was developed for the COMP334 Web Application and Technologies course.

## Main Idea
The platform has two main user roles:

- **Client**: browses services, views service details, adds services to cart, and places orders.
- **Freelancer**: creates service listings, manages their services, updates service status, and handles orders.

Guests can browse active services and view service details, while logged-in users get role-specific features.

## Features

### User Authentication
- User registration
- User login
- User logout
- Password hashing
- Session-based authentication
- Role-based access control
- Account status validation
- Login attempt limiting

### Role-Based Navigation
- Guest navigation
- Client navigation
- Freelancer navigation
- User profile card in the header
- Cart badge for clients
- Active navigation styling

### Service Browsing
- Browse active services
- Search services by title or description
- Filter services by category
- Sort services by newest, price, or delivery time
- Pagination
- Featured service badges
- Service cards with images, freelancer name, category, price, and delivery time

### Service Details
- View full service information
- View service images
- View freelancer information
- Display price, delivery time, revisions, status, and featured state
- Role-based action buttons
- Inactive services are hidden from users except the service owner

### Freelancer Service Management
- Create new services
- Upload 1 to 3 service images
- Save services as active or draft
- Edit existing services
- Replace main service image
- Activate or deactivate services
- Feature or unfeature services
- Soft-delete services by marking them inactive
- View freelancer service dashboard
- Service statistics:
  - Total services
  - Active services
  - Inactive services
  - Featured services

### Cart and Orders
- Add services to cart
- View cart items
- Remove services from cart
- Calculate service fee
- Place orders
- View orders
- View order details
- Update order status
- Delivery and completion workflow
- Revision request workflow

### Static Pages
- Terms of Service page
- Privacy Policy page
- Contact page

## Tech Stack
- PHP
- MySQL
- PDO
- HTML5
- CSS3
- Sessions
- File Uploads
- XAMPP / Apache
- phpMyAdmin

## Database
The project uses a MySQL database.

Default local database name:

```text
baselhub_final
