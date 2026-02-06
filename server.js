require('dotenv').config();
const express = require('express');
const mysql = require('mysql');
const bodyParser = require('body-parser');
const path = require('path');

const app = express();
const PORT = process.env.PORT || 5000;

// Middleware
app.use(bodyParser.json());
app.use(express.static('public'));

// MySQL Connection
const db = mysql.createConnection({
  host: process.env.DB_HOST || 'localhost',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASS || '',
  database: process.env.DB_NAME || 'business_site',
});

db.connect((err) => {
  if (err) throw err;
  console.log('✅ Connected to MySQL');
});

// Submit Form Endpoint
app.post('/submit-form', (req, res) => {
  const {
    name, email, phone, business, projectType,
    features, pages, budget, deadline, description
  } = req.body;

  const featuresStr = features?.join(', ') || '';

  const sql = `
    INSERT INTO form_submissions
    (name, email, phone, business, projectType, features, pages, budget, deadline, description)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
  `;

  db.query(sql, [
    name, email, phone, business, projectType, featuresStr, pages, budget, deadline, description
  ], (err, result) => {
    if (err) {
      console.error(err);
      return res.status(500).send("❌ Server error");
    }
    res.send("✅ Form submitted successfully!");
  });
});

// Start Server
app.listen(PORT, () => {
  console.log(`🚀 Server running at http://localhost:${PORT}`);
});
