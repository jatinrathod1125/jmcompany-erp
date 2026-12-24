/** @type {import('tailwindcss').Config} */
export default {
  content: ['./resources/**/*.blade.php','./resources/**/*.js'],
  theme:{extend:{
    fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']},
    colors:{brand:{50:'#eef2ff',100:'#e0e7ff',500:'#6366f1',600:'#4f46e5',700:'#4338ca'}},
    boxShadow:{card:'0 1px 2px rgba(16,24,40,.05)',lift:'0 12px 32px -12px rgba(16,24,40,.25)'},
  }},
  plugins:[],
};
