#!/usr/bin/env python3
"""
演示文件 - 展示如何从Cursor Agent获取代码
创建时间: 2025-09-12
"""

class Calculator:
    """简单的计算器类"""
    
    def __init__(self):
        self.history = []
    
    def add(self, a, b):
        """加法运算"""
        result = a + b
        self.history.append(f"{a} + {b} = {result}")
        return result
    
    def subtract(self, a, b):
        """减法运算"""
        result = a - b
        self.history.append(f"{a} - {b} = {result}")
        return result
    
    def multiply(self, a, b):
        """乘法运算"""
        result = a * b
        self.history.append(f"{a} × {b} = {result}")
        return result
    
    def divide(self, a, b):
        """除法运算"""
        if b == 0:
            raise ValueError("除数不能为零")
        result = a / b
        self.history.append(f"{a} ÷ {b} = {result}")
        return result
    
    def get_history(self):
        """获取计算历史"""
        return self.history

def main():
    """主函数 - 演示计算器使用"""
    calc = Calculator()
    
    print("=== Cursor Agent 创建的计算器演示 ===")
    print(f"10 + 5 = {calc.add(10, 5)}")
    print(f"10 - 3 = {calc.subtract(10, 3)}")
    print(f"6 × 7 = {calc.multiply(6, 7)}")
    print(f"20 ÷ 4 = {calc.divide(20, 4)}")
    
    print("\n计算历史:")
    for record in calc.get_history():
        print(f"  {record}")

if __name__ == "__main__":
    main()