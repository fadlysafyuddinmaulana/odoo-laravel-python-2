from flask import Flask, jsonify, request
from services.odoo_client import get_products, get_low_stock_products
import traceback

app = Flask(__name__)


@app.route('/products', methods=['GET'])
def products():
    """Get all products from Odoo"""
    try:
        limit = request.args.get('limit', default=500, type=int)
        products_data = get_products(limit)
        
        return jsonify({
            'status': 'success',
            'data': products_data,
            'count': len(products_data)
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e),
            'data': []
        }), 500


@app.route('/products/low-stock', methods=['GET'])
def low_stock_products():
    """Get products with low stock"""
    try:
        threshold = request.args.get('threshold', default=10, type=int)
        limit = request.args.get('limit', default=500, type=int)
        products_data = get_low_stock_products(threshold, limit)
        
        return jsonify({
            'status': 'success',
            'data': products_data,
            'count': len(products_data),
            'threshold': threshold
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e),
            'data': []
        }), 500


@app.route('/analyze', methods=['GET', 'POST'])
def analyze():
    """Analyze products - accept posted JSON or fetch from Odoo"""
    try:
        data = None
        
        # Accept posted JSON data
        if request.method == 'POST':
            data = request.get_json(silent=True)
        
        # If no data provided, fetch from Odoo
        if not data:
            data = get_products(limit=500)
        
        if not isinstance(data, list):
            data = []
        
        # Analyze each product
        analyzed = []
        for product in data:
            if isinstance(product, dict):
                stock = product.get('stock') or product.get('qty_available') or 0
                try:
                    stock_int = int(stock) if stock is not None else 0
                except (ValueError, TypeError):
                    stock_int = 0
                
                # Add analysis
                product['status'] = 'LOW STOCK' if stock_int < 10 else 'OK'
                product['stock_level'] = stock_int
                analyzed.append(product)
        
        return jsonify({
            'status': 'success',
            'data': analyzed,
            'count': len(analyzed)
        })
    except Exception as e:
        return jsonify({
            'status': 'error',
            'message': str(e),
            'data': [],
            'traceback': traceback.format_exc()
        }), 500


@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint"""
    return jsonify({
        'status': 'healthy',
        'service': 'Odoo Product Analysis Service'
    })


@app.errorhandler(404)
def not_found(error):
    return jsonify({
        'status': 'error',
        'message': 'Endpoint not found'
    }), 404


@app.errorhandler(500)
def internal_error(error):
    return jsonify({
        'status': 'error',
        'message': 'Internal server error'
    }), 500


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)