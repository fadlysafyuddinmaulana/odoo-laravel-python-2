import requests
import os
from typing import List, Dict, Optional

class OdooClient:
    def __init__(self, url: str = None, db: str = None, username: str = None, password: str = None):
        """Initialize Odoo client with connection parameters"""
        self.url = url or os.getenv('ODOO_URL', 'http://localhost:8069')
        self.db = db or os.getenv('ODOO_DB', os.getenv('ODOO_DATABASE', 'odoo_inventory_demo'))
        self.username = username or os.getenv('ODOO_USERNAME', 'openpg')
        self.password = password or os.getenv('ODOO_API_KEY', os.getenv('ODOO_PASSWORD', 'openpgpwd'))
        self.uid = None
        self._session = requests.Session()
        self._session.headers.update({
            'Content-Type': 'application/json',
        })
    
    def _jsonrpc_call(self, service: str, method: str, args: list = None, kwargs: dict = None) -> dict:
        """Make a JSON-RPC call to Odoo"""
        if args is None:
            args = []
        if kwargs is None:
            kwargs = {}
        
        payload = {
            'jsonrpc': '2.0',
            'method': 'call',
            'params': {
                'service': service,
                'method': method,
                'args': args,
                'kwargs': kwargs,
            },
            'id': 1,
        }
        
        try:
            response = self._session.post(f'{self.url}/jsonrpc', json=payload, timeout=30)
            response.raise_for_status()
            result = response.json()
            
            if 'error' in result:
                error_msg = result.get('error', {}).get('data', {}).get('message') or result['error'].get('message', 'Unknown error')
                raise Exception(f"Odoo API Error: {error_msg}")
            
            return result.get('result', {})
        except requests.exceptions.RequestException as e:
            raise Exception(f"Failed to connect to Odoo: {str(e)}")
    
    def authenticate(self) -> int:
        """Authenticate with Odoo and get user ID"""
        try:
            uid = self._jsonrpc_call(
                'common',
                'login',
                [self.db, self.username, self.password]
            )
            
            if not isinstance(uid, int) or uid <= 0:
                raise Exception('Invalid Odoo credentials or user account is locked')
            
            self.uid = uid
            return uid
        except Exception as e:
            raise Exception(f"Authentication failed: {str(e)}")
    
    def get_products(self, limit: int = 500, fields: List[str] = None) -> List[Dict]:
        """Get all products from Odoo"""
        if not self.uid:
            self.authenticate()
        
        if fields is None:
            fields = [
                'id',
                'name',
                'list_price',
                'qty_available',
                'image_1920',
                'barcode',
                'default_code',
                'categ_id',
                'type'
            ]
        
        try:
            products = self._jsonrpc_call(
                'object',
                'execute_kw',
                [self.db, self.uid, self.password, 'product.product', 'search_read', [[]]],
                {
                    'fields': fields,
                    'limit': limit,
                    'order': 'name asc',
                }
            )
            
            if not isinstance(products, list):
                raise Exception('Unexpected response format from Odoo')
            
            return [self._normalize_product(p) for p in products]
        except Exception as e:
            raise Exception(f"Failed to fetch products: {str(e)}")
    
    def _normalize_product(self, product: dict) -> dict:
        """Normalize product data from Odoo"""
        # Handle categ_id which is a tuple [id, name]
        categ_id = product.get('categ_id')
        if isinstance(categ_id, (list, tuple)):
            categ_id = categ_id[1] if len(categ_id) > 1 else None
        
        return {
            'id': int(product.get('id', 0)),
            'name': str(product.get('name', '')),
            'list_price': float(product.get('list_price', 0)),
            'qty_available': float(product.get('qty_available', 0)),
            'image_1920': product.get('image_1920'),
            'barcode': product.get('barcode'),
            'default_code': product.get('default_code'),
            'categ_id': categ_id,
            'type': product.get('type', 'product'),
        }
    
    def search_products(self, domain: list = None, limit: int = 500, fields: List[str] = None) -> List[Dict]:
        """Search products with a domain filter"""
        if not self.uid:
            self.authenticate()
        
        if domain is None:
            domain = []
        
        if fields is None:
            fields = ['id', 'name', 'list_price', 'qty_available', 'image_1920']
        
        try:
            products = self._jsonrpc_call(
                'object',
                'execute_kw',
                [self.db, self.uid, self.password, 'product.product', 'search_read', [domain]],
                {
                    'fields': fields,
                    'limit': limit,
                    'order': 'name asc',
                }
            )
            
            return [self._normalize_product(p) for p in products]
        except Exception as e:
            raise Exception(f"Failed to search products: {str(e)}")
    
    def get_product_by_id(self, product_id: int) -> Optional[Dict]:
        """Get a single product by ID"""
        try:
            products = self.search_products(
                domain=[['id', '=', product_id]],
                limit=1
            )
            return products[0] if products else None
        except Exception as e:
            raise Exception(f"Failed to fetch product {product_id}: {str(e)}")


def get_products(limit: int = 500) -> List[Dict]:
    """Get products from Odoo - main entry point"""
    try:
        client = OdooClient()
        return client.get_products(limit)
    except Exception as e:
        print(f"Error fetching products: {str(e)}")
        return []


def get_products_by_category(category_id: int = None, limit: int = 500) -> List[Dict]:
    """Get products filtered by category"""
    try:
        client = OdooClient()
        domain = [['categ_id', '=', category_id]] if category_id else []
        return client.search_products(domain, limit)
    except Exception as e:
        print(f"Error fetching products by category: {str(e)}")
        return []


def get_low_stock_products(threshold: int = 10, limit: int = 500) -> List[Dict]:
    """Get products with stock below threshold"""
    try:
        client = OdooClient()
        domain = [['qty_available', '<', threshold]]
        return client.search_products(domain, limit)
    except Exception as e:
        print(f"Error fetching low stock products: {str(e)}")
        return []