#!/usr/bin/env python3
"""
CampusCart Analytics – analytics.py
Connects to local MySQL, generates campus-wide insights
"""

import mysql.connector
import json
import sys
from datetime import datetime, timedelta
from collections import defaultdict

# ─── Config ─────────────────────────────────────────────────────────
DB_CONFIG = {
    "host":     "localhost",
    "user":     "root",
    "password": "",          
    "database": "campuscart_db",
    "port":     3306,
}

def connect():
    return mysql.connector.connect(**DB_CONFIG)


# ─── Helpers ────────────────────────────────────────────────────────
def fetch(cursor, query, params=None):
    cursor.execute(query, params or ())
    return cursor.fetchall()


def fetch_one(cursor, query, params=None):
    cursor.execute(query, params or ())
    return cursor.fetchone()


# ─── Analytics Functions ─────────────────────────────────────────────
def overall_summary(cursor):
    """Top-level platform KPIs."""
    q = """
        SELECT
            (SELECT COUNT(*) FROM students WHERE is_active=1)           AS total_students,
            (SELECT COUNT(*) FROM listings WHERE status='active')       AS active_listings,
            (SELECT COUNT(*) FROM transactions)                         AS total_transactions,
            (SELECT COUNT(*) FROM transactions WHERE status='completed') AS completed_transactions,
            (SELECT COALESCE(SUM(amount),0) FROM transactions
             WHERE transaction_type='sell' AND status='completed')       AS total_revenue,
            (SELECT COUNT(*) FROM reviews)                              AS total_reviews,
            (SELECT COALESCE(AVG(rating),0) FROM reviews)               AS avg_platform_rating
    """
    row = fetch_one(cursor, q)
    return {
        "total_students":          row["total_students"],
        "active_listings":         row["active_listings"],
        "total_transactions":      row["total_transactions"],
        "completed_transactions":  row["completed_transactions"],
        "total_revenue":           float(row["total_revenue"]),
        "total_reviews":           row["total_reviews"],
        "avg_platform_rating":     round(float(row["avg_platform_rating"]), 2),
    }


def monthly_transactions(cursor, months=6):
    """Transaction counts by month for last N months."""
    cutoff = datetime.now() - timedelta(days=months * 30)
    rows = fetch(cursor, """
        SELECT DATE_FORMAT(requested_at, '%%Y-%%m') AS month,
               transaction_type,
               COUNT(*) AS count
        FROM transactions
        WHERE requested_at >= %s
        GROUP BY month, transaction_type
        ORDER BY month
    """, (cutoff,))

    by_month = defaultdict(lambda: {"sell": 0, "rent": 0, "borrow": 0})
    for row in rows:
        by_month[row["month"]][row["transaction_type"]] = row["count"]

    return [{"month": m, **vals} for m, vals in sorted(by_month.items())]


def category_performance(cursor):
    """Listings and transactions per category."""
    rows = fetch(cursor, """
        SELECT c.name,
               COUNT(DISTINCT l.id)            AS listing_count,
               COUNT(DISTINCT t.id)            AS txn_count,
               COALESCE(SUM(t.amount), 0)      AS revenue
        FROM categories c
        LEFT JOIN listings l    ON c.id = l.category_id AND l.status = 'active'
        LEFT JOIN transactions t ON t.listing_id = l.id AND t.status = 'completed'
        GROUP BY c.id
        ORDER BY txn_count DESC
    """)
    return [
        {
            "category":      r["name"],
            "listings":      r["listing_count"],
            "transactions":  r["txn_count"],
            "revenue":       float(r["revenue"]),
        }
        for r in rows
    ]


def top_students(cursor, n=10):
    """Top students by sales (completed sell transactions)."""
    rows = fetch(cursor, """
        SELECT s.name, s.email, s.department, s.year,
               COUNT(t.id) AS sales_count,
               COALESCE(SUM(t.amount), 0) AS revenue,
               s.average_rating
        FROM students s
        JOIN transactions t ON s.id = t.seller_id
            AND t.transaction_type = 'sell'
            AND t.status = 'completed'
        GROUP BY s.id
        ORDER BY sales_count DESC
        LIMIT %s
    """, (n,))

    return [
        {
            "name":        r["name"],
            "email":       r["email"],
            "department":  r["department"] or "—",
            "year":        r["year"] or "—",
            "sales":       r["sales_count"],
            "revenue":     float(r["revenue"]),
            "rating":      float(r["average_rating"] or 0),
        }
        for r in rows
    ]


def listing_type_distribution(cursor):
    """Count of active listings by type."""
    rows = fetch(cursor, """
        SELECT listing_type, COUNT(*) AS count
        FROM listings WHERE status = 'active'
        GROUP BY listing_type
    """)
    return {r["listing_type"]: r["count"] for r in rows}


def department_activity(cursor):
    """Activity stats per department."""
    rows = fetch(cursor, """
        SELECT s.department,
               COUNT(DISTINCT l.id) AS listings,
               COUNT(DISTINCT t.id) AS transactions
        FROM students s
        LEFT JOIN listings     l ON s.id = l.student_id
        LEFT JOIN transactions t ON s.id = t.buyer_id OR s.id = t.seller_id
        WHERE s.department IS NOT NULL AND s.department != ''
        GROUP BY s.department
        ORDER BY transactions DESC
    """)
    return [
        {"department": r["department"], "listings": r["listings"], "transactions": r["transactions"]}
        for r in rows
    ]


def generate_report(output_format="json"):
    """Generate complete analytics report."""
    conn = connect()
    conn.row_factory = None  # Use dict cursor
    cursor = conn.cursor(dictionary=True)

    report = {
        "generated_at":            datetime.now().isoformat(),
        "summary":                 overall_summary(cursor),
        "monthly_transactions":    monthly_transactions(cursor),
        "category_performance":    category_performance(cursor),
        "top_students":            top_students(cursor),
        "listing_type_distribution": listing_type_distribution(cursor),
        "department_activity":     department_activity(cursor),
    }

    cursor.close()
    conn.close()

    if output_format == "json":
        return json.dumps(report, indent=2, default=str)
    return report


# ─── CLI entry point ─────────────────────────────────────────────────
if __name__ == "__main__":
    fmt = sys.argv[1] if len(sys.argv) > 1 else "json"
    try:
        print(generate_report(fmt))
    except mysql.connector.Error as e:
        print(json.dumps({"error": str(e)}), file=sys.stderr)
        sys.exit(1)
